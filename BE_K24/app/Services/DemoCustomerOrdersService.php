<?php

namespace App\Services;

use App\Models\{DonHang, KhachHang, Ve};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB, Hash};
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Synthetic local data only. Never calls email, a payment gateway, or registration notifications. */
class DemoCustomerOrdersService
{
    public function seed(string $password, bool $dryRun = false): array
    {
        if (!app()->environment(['local', 'testing']) || config('database.connections.'.config('database.default').'.driver') !== 'sqlite') {
            throw new RuntimeException('Demo orders may only be generated in local/testing SQLite.');
        }
        if (strlen($password) < 12) throw new RuntimeException('Use a local demo password of at least 12 characters.');
        $fixture=json_decode(file_get_contents(database_path('data/demo-customers-20261115.json')),true,64,JSON_THROW_ON_ERROR);
        $profiles=$fixture['customers'];
        if (count($profiles)!==30 || count(array_unique(array_column($profiles,'email')))!==30) throw new RuntimeException('Expected 30 unique fictional customers.');
        $now=CarbonImmutable::now('Asia/Ho_Chi_Minh');
        DB::beginTransaction();
        try {
            if(DB::table('khach_hangs')->whereIn('email',array_column($profiles,'email'))->exists()) {
                throw new RuntimeException('A demo email already exists; existing accounts are not overwritten.');
            }
            $shows=DB::table('suat_chieus as s')->join('phims as p','p.id','=','s.id_phim')->join('phong_chieus as r','r.id','=','s.id_phong_chieu')
                ->where('s.tinh_trang',1)->where('p.tinh_trang',2)->where('r.is_active',1)->where('r.tinh_trang',1)
                ->where('s.ngay_chieu','>',$now->toDateString())->where('s.ngay_chieu','<=',$now->addDays(35)->toDateString())
                ->orderBy('s.ngay_chieu')->orderBy('s.thoi_gian_bat_dau')->get(['s.*','p.ten_phim','p.the_loai','p.thoi_luong','p.hinh_anh','r.ten_phong']);
            if($shows->isEmpty())throw new RuntimeException('Future active shows are required.');
            $serviceIds=$this->ensureServices();
            $services=DB::table('dich_vus')->whereIn('id',$serviceIds)->get()->keyBy('id');
            $hash=Hash::make($password); $accounts=[]; $orderRows=[]; $used=[]; $ordersByCustomer=[];
            foreach($profiles as $index=>$profile) {
                $joined=$now->subDays(14+$index*3)->setTime(9+($index%10),($index*7)%60);
                $customer=KhachHang::create(['ho_va_ten'=>$profile['ho_va_ten'],'email'=>$profile['email'],
                    'ngay_sinh'=>$profile['ngay_sinh'],'so_dien_thoai'=>null,'cccd'=>null,'password'=>$hash,
                    'is_active'=>1,'is_block'=>0,'diem_tich_luy'=>0,'tong_chi_tieu'=>0,'hang_thanh_vien'=>'bronze',
                    'created_at'=>$joined,'updated_at'=>$joined]);
                // created_at is guarded; set the synthetic join date explicitly without touching any real account.
                DB::table('khach_hangs')->where('id',$customer->id)->update(['created_at'=>$joined,'updated_at'=>$joined]);
                $accounts[]=['id'=>$customer->id,'name'=>$profile['ho_va_ten'],'email'=>$profile['email'],'orders'=>[]];
            }
            $sequence=0;
            foreach($accounts as $accountIndex=>&$account) {
                for($n=0;$n<1+($accountIndex%3);$n++,$sequence++) {
                    $kind=$n===0?'paid':'pending';
                    $ordersByCustomer[]=['account_index'=>$accountIndex,'kind'=>$kind,'sequence'=>$sequence];
                }
            }
            unset($account);
            // Each account has a paid order; distribute the remaining 30 as 18 open and 12 cancelled.
            $other=0;
            foreach($ordersByCustomer as &$spec)if($spec['kind']!=='paid'){$spec['kind']=$other++<18?'pending':'cancelled';}
            unset($spec);
            foreach($ordersByCustomer as $spec) {
                $i=$spec['sequence']; $kind=$spec['kind']; $accountIndex=$spec['account_index'];
                $count=1+($i%4); $chosen=null; $tickets=collect();
                for($attempt=0;$attempt<$shows->count();$attempt++) {
                    $show=$shows[($i*17+$attempt)%$shows->count()];
                    $query=DB::table('ves')->where('id_suat_chieu',$show->id)->where('id_don_hang',0)->where('tinh_trang',Ve::CHUA_THANH_TOAN)
                        ->where('is_check_in',0)->where('gia_ve','>=',0)->whereExists(function($seat)use($show){
                            $seat->selectRaw('1')->from('ghes')->whereColumn('ghes.ten_ghe','ves.ten_ghe')->where('ghes.id_phong_chieu',$show->id_phong_chieu)->where('ghes.tinh_trang',1);
                        });
                    if($used)$query->whereNotIn('id',$used);
                    $tickets=$query->orderBy('ten_ghe')->lockForUpdate()->limit($count)->get();
                    if($tickets->count()===$count){$chosen=$show;break;}
                }
                if(!$chosen)throw new RuntimeException('Not enough available seats for demo orders.');
                array_push($used,...$tickets->pluck('id')->all());
                $created=$kind==='pending'?$now->subMinutes($i%9):$now->subDays(1+($i%12))->setTime(8+($i%12),($i*13)%60);
                $items=[];
                if($i%3!==0 && $serviceIds) {
                    $service=$services[$serviceIds[$i%count($serviceIds)]];
                    $quantity=1+($i%2);
                    $items[]=['id_dich_vu'=>$service->id,'so_luong'=>$quantity,'don_gia'=>(int)$service->gia,'thanh_tien'=>(int)$service->gia*$quantity,
                        'trang_thai_chuan_bi'=>$kind==='paid'?($i%4):0,'ghi_chu'=>''];
                }
                $total=(int)$tickets->sum('gia_ve')+array_sum(array_column($items,'thanh_tien'));
                $order=DonHang::create(['id_khach_hang'=>$accounts[$accountIndex]['id'],'ma_don_hang'=>'DH'.strtolower(substr(str_replace('-','',Str::uuid()->toString()),0,8)),
                    'ngay_dat'=>$created,'tong_tien'=>$total,'giam_gia'=>0,'tien_thuc_nhan'=>$total,'id_voucher'=>0,
                    'is_thanh_toan'=>$kind==='paid'?1:0,'trang_thai'=>match($kind){'paid'=>1,'pending'=>0,default=>2},
                    'ly_do_huy'=>$kind==='cancelled'?'Khách thay đổi kế hoạch xem phim.':null,
                    'huy_luc'=>$kind==='cancelled'?$created->addMinutes(12):null,
                    'diem_tich_luy_da_cong'=>$kind==='paid'?(int)floor($total/10000):0,
                    'cong_diem_luc'=>$kind==='paid'?$created->addMinutes(3):null]);
                DB::table('don_hangs')->where('id',$order->id)->update(['created_at'=>$created,'updated_at'=>$kind==='paid'?$created->addMinutes(3):$created]);
                if($kind==='cancelled') {
                    $snapshot=$tickets->map(fn($ticket)=>['id'=>$ticket->id,'ma_ve'=>$ticket->ma_ve,'ten_ghe'=>$ticket->ten_ghe,'gia_ve'=>$ticket->gia_ve,
                        'tinh_trang'=>Ve::DA_HUY,'id_suat_chieu'=>$chosen->id,'ngay_chieu'=>$chosen->ngay_chieu,'thoi_gian_bat_dau'=>$chosen->thoi_gian_bat_dau,
                        'thoi_gian_ket_thuc'=>$chosen->thoi_gian_ket_thuc,'ten_phim'=>$chosen->ten_phim,'the_loai'=>$chosen->the_loai,
                        'thoi_luong'=>$chosen->thoi_luong,'hinh_anh'=>$chosen->hinh_anh,'ten_phong'=>$chosen->ten_phong])->all();
                    $order->du_lieu_ve_huy=$snapshot; $order->save();
                } else {
                    $updated=DB::table('ves')->whereIn('id',$tickets->pluck('id'))->where('id_don_hang',0)->where('tinh_trang',1)
                        ->update(['id_don_hang'=>$order->id,'tinh_trang'=>$kind==='paid'?Ve::DA_THANH_TOAN:Ve::CHUA_THANH_TOAN,'updated_at'=>$created]);
                    if($updated!==$count)throw new RuntimeException('Seat ownership changed; generation rolled back.');
                }
                foreach($items as $item) {
                    DB::table('chi_tiet_dich_vus')->insert($item+['id_don_hang'=>$order->id,'created_at'=>$created,'updated_at'=>$created,
                        'nhan_luc'=>$item['trang_thai_chuan_bi']===3?$created->addMinutes(15):null]);
                    if($kind!=='cancelled' && (bool)$services[$item['id_dich_vu']]->can_quan_ly_ton_kho) {
                        $stock=DB::table('dich_vus')->where('id',$item['id_dich_vu'])->where('so_luong_ton','>=',$item['so_luong'])->decrement('so_luong_ton',$item['so_luong']);
                        if(!$stock)throw new RuntimeException('Insufficient demo service inventory.');
                    }
                }
                if($kind==='paid') {
                    DB::table('khach_hangs')->where('id',$accounts[$accountIndex]['id'])->increment('tong_chi_tieu',$total);
                    DB::table('khach_hangs')->where('id',$accounts[$accountIndex]['id'])->increment('diem_tich_luy',(int)floor($total/10000));
                }
                $row=['id'=>$order->id,'code'=>$order->ma_don_hang,'state'=>$kind,'amount'=>$total,'movie'=>$chosen->ten_phim,'date'=>$chosen->ngay_chieu,
                    'time'=>$chosen->thoi_gian_bat_dau,'seats'=>$tickets->pluck('ten_ghe')->all()];
                $accounts[$accountIndex]['orders'][]=$row; $orderRows[]=$row;
            }
            foreach($accounts as $account) {
                $spent=(int)DB::table('khach_hangs')->where('id',$account['id'])->value('tong_chi_tieu');
                DB::table('khach_hangs')->where('id',$account['id'])->update(['hang_thanh_vien'=>LoyaltyService::rankForSpend($spent)]);
            }
            $result=['synthetic'=>true,'local_only'=>true,'dry_run'=>$dryRun,'accounts_created'=>count($accounts),'orders_created'=>count($orderRows),
                'paid'=>count(array_filter($orderRows,fn($row)=>$row['state']==='paid')),'pending'=>count(array_filter($orderRows,fn($row)=>$row['state']==='pending')),
                'cancelled'=>count(array_filter($orderRows,fn($row)=>$row['state']==='cancelled')),'accounts'=>$accounts];
            $dryRun?DB::rollBack():DB::commit();
            return $result;
        } catch(Throwable $error) { DB::rollBack(); throw $error; }
    }

    private function ensureServices(): array
    {
        $existing=DB::table('dich_vus')->where('tinh_trang',1)->where(function($query){$query->where('can_quan_ly_ton_kho',0)->orWhere('so_luong_ton','>=',100);})->orderBy('id')->pluck('id')->all();
        if($existing)return $existing;
        if(DB::table('dich_vus')->exists())return [];
        $ids=[];
        foreach([['Bắp rang bơ vừa',45000,'Bắp rang bơ phần vừa.'],['Coca-Cola 500ml',25000,'Nước ngọt chai 500ml.'],['Combo hai người',115000,'Một bắp lớn và hai nước ngọt.']] as [$name,$price,$description]) {
            $ids[]=DB::table('dich_vus')->insertGetId(['ten_dich_vu'=>$name,'gia'=>$price,'mo_ta'=>$description,'hinh_anh'=>'/images/cinema-combo.svg',
                'loai_dich_vu'=>'combo','so_luong_ton'=>500,'nguong_canh_bao_ton'=>20,'can_quan_ly_ton_kho'=>1,'tinh_trang'=>1,'created_at'=>now(),'updated_at'=>now()]);
        }
        return $ids;
    }
}

<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Services\DemoCustomerOrdersService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Bus, DB, Hash, Http, Mail, Queue};
use Tests\TestCase;

class DemoCustomerOrdersTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'FAKE_LOCAL_ONLY_2026!';

    protected function setUp(): void
    {
        parent::setUp();
        $now = CarbonImmutable::parse('2026-11-15 20:00:00', 'Asia/Ho_Chi_Minh');
        Carbon::setTestNow($now);
        CarbonImmutable::setTestNow($now);
        Http::fake();
        Http::preventStrayRequests();

        $movies = [];
        foreach (['Đêm Trên Phố', 'Chuyến Đi Cuối Tuần'] as $title) {
            $movies[] = DB::table('phims')->insertGetId(['ten_phim'=>$title,'tinh_trang'=>2,'thoi_luong'=>110,'ngay_phat_hanh'=>'2026-11-01']);
        }
        $rooms = [];
        for ($room = 0; $room < 2; $room++) {
            $id = DB::table('phong_chieus')->insertGetId(['ten_phong'=>'Phòng '.($room+1),'hang_ngang'=>10,'hang_doc'=>4,'is_active'=>1,'tinh_trang'=>1]);
            $rooms[] = $id;
            foreach (['A','B','C','D'] as $row) {
                for ($column = 1; $column <= 10; $column++) {
                    DB::table('ghes')->insert(['id_phong_chieu'=>$id,'ten_ghe'=>$row.$column,'gia_ghe'=>65000,'ma_loai_ghe'=>'ghe_thuong','tinh_trang'=>1]);
                }
            }
        }
        for ($index = 0; $index < 20; $index++) {
            $date = $now->addDays(1+intdiv($index,4))->toDateString();
            $time = $index % 4 < 2 ? '14:00:00' : '19:00:00';
            $room = $rooms[$index%2];
            $show = DB::table('suat_chieus')->insertGetId(['id_phim'=>$movies[$index%2],'id_phong_chieu'=>$room,
                'ngay_chieu'=>$date,'thoi_gian_bat_dau'=>$time,'thoi_gian_ket_thuc'=>$time==='14:00:00'?'15:50:00':'20:50:00','tinh_trang'=>1]);
            foreach (DB::table('ghes')->where('id_phong_chieu',$room)->get() as $seat) {
                DB::table('ves')->insert(['ma_ve'=>'DEMO-UNIT-'.$show.'-'.$seat->id,'id_suat_chieu'=>$show,
                    'id_don_hang'=>0,'ten_ghe'=>$seat->ten_ghe,'gia_ve'=>$time==='14:00:00'?70000:75000,
                    'ma_loai_ghe'=>'ghe_thuong','tinh_trang'=>1,'is_check_in'=>0]);
            }
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_thirty_login_accounts_and_sixty_consistent_orders_are_seeded_without_external_effects(): void
    {
        app(DemoCustomerOrdersService::class)->seed(self::PASSWORD);
        $customers = DB::table('khach_hangs')->get();
        $this->assertCount(30,$customers);
        foreach ($customers as $customer) {
            $this->assertTrue(Hash::check(self::PASSWORD,$customer->password));
            $this->assertSame(1,(int)$customer->is_active);
            $this->assertSame(0,(int)$customer->is_block);
            $this->assertMatchesRegularExpression('/^demo\.customer(?:0[1-9]|[12][0-9]|30)@example\.invalid$/',$customer->email);
            $this->assertNull($customer->so_dien_thoai);
            $this->assertNull($customer->cccd);
        }
        $this->assertCount(30,$customers->pluck('email')->unique());
        $orders = DonHang::all();
        $this->assertCount(60,$orders);
        $this->assertSame(30,$orders->where('trang_thai',1)->count());
        $this->assertSame(18,$orders->where('trang_thai',0)->count());
        $this->assertSame(12,$orders->where('trang_thai',2)->count());
        $this->assertCount(60,$orders->pluck('ma_don_hang')->unique());
        foreach ($customers as $customer) {
            $owned = $orders->where('id_khach_hang',$customer->id);
            $this->assertGreaterThanOrEqual(1,$owned->count());
            $this->assertLessThanOrEqual(3,$owned->count());
            $paid = $owned->where('trang_thai',1);
            $this->assertSame((int)$paid->sum('tien_thuc_nhan'),(int)$customer->tong_chi_tieu);
            $this->assertSame((int)$paid->sum('diem_tich_luy_da_cong'),(int)$customer->diem_tich_luy);
        }
        foreach ($orders as $order) $this->assertOrderConsistent($order);
        $this->assertSame(3,DB::table('dich_vus')->count());
        $this->assertGreaterThan(0,DB::table('chi_tiet_dich_vus')->count());
        $this->assertSame(0,DB::table('dich_vus')->where('so_luong_ton','<',0)->count());
        $this->assertNoExternalEffects();
    }

    public function test_dry_run_rolls_back_all_customer_order_ticket_and_stock_changes(): void
    {
        $before=$this->snapshot();
        app(DemoCustomerOrdersService::class)->seed(self::PASSWORD,true);
        $this->assertSame($before,$this->snapshot());
        $this->assertNoExternalEffects();
    }

    public function test_existing_customer_email_collision_aborts_without_overwriting_account_or_bookings(): void
    {
        $fixture=json_decode(file_get_contents(database_path('data/demo-customers-20261115.json')),true,64,JSON_THROW_ON_ERROR);
        DB::table('khach_hangs')->insert(['ho_va_ten'=>'Existing Customer','email'=>$fixture['customers'][0]['email'],
            'password'=>Hash::make('ORIGINAL_PASSWORD'),'is_active'=>1,'is_block'=>0]);
        $before=$this->snapshot();
        $service=app(DemoCustomerOrdersService::class);
        $rejected=false;
        try { $service->seed(self::PASSWORD); }
        catch (\Throwable) { $rejected=true; }
        $this->assertTrue($rejected,'An existing customer must not be reused or overwritten by demo creation.');
        $this->assertSame($before,$this->snapshot());
        $this->assertNoExternalEffects();
    }

    public function test_production_environment_refuses_demo_creation(): void
    {
        $before=$this->snapshot();
        $service=app(DemoCustomerOrdersService::class);
        $this->app->instance('env','production');
        $rejected=false;
        try { $service->seed(self::PASSWORD); }
        catch (\Throwable) { $rejected=true; }
        finally { $this->app->instance('env','testing'); }
        $this->assertTrue($rejected,'Demo creation must never be available in production.');
        $this->assertSame($before,$this->snapshot());
        $this->assertNoExternalEffects();
    }

    public function test_existing_service_stock_and_owned_ticket_are_preserved_consistently(): void
    {
        $service=DB::table('dich_vus')->insertGetId(['ten_dich_vu'=>'Bắp ngọt vừa','hinh_anh'=>'','gia'=>45000,
            'mo_ta'=>'Local service fixture','tinh_trang'=>1,'so_luong_ton'=>500,'can_quan_ly_ton_kho'=>1]);
        $ticket=DB::table('ves')->orderBy('id')->first();
        DB::table('ves')->where('id',$ticket->id)->update(['id_don_hang'=>98765,'tinh_trang'=>2]);
        $protected=DB::table('ves')->find($ticket->id);
        app(DemoCustomerOrdersService::class)->seed(self::PASSWORD);
        $this->assertEquals($protected,DB::table('ves')->find($ticket->id));
        $this->assertSame(1,DB::table('dich_vus')->count());
        $consumed=DB::table('chi_tiet_dich_vus as items')->join('don_hangs as orders','orders.id','=','items.id_don_hang')
            ->where('items.id_dich_vu',$service)->where('orders.trang_thai','!=',2)->sum('items.so_luong');
        $this->assertSame(500-(int)$consumed,(int)DB::table('dich_vus')->where('id',$service)->value('so_luong_ton'));
        $this->assertNoExternalEffects();
    }

    public function test_started_hidden_and_inactive_room_tickets_are_not_allocated_to_demo_orders(): void
    {
        $public=DB::table('phims')->where('tinh_trang',2)->value('id');
        $hidden=DB::table('phims')->insertGetId(['ten_phim'=>'Phim ẩn','tinh_trang'=>0,'thoi_luong'=>90,'ngay_phat_hanh'=>'2026-11-01']);
        $room=DB::table('phong_chieus')->where('is_active',1)->value('id');
        $inactive=DB::table('phong_chieus')->insertGetId(['ten_phong'=>'Phòng tắt','hang_ngang'=>1,'hang_doc'=>1,'is_active'=>0,'tinh_trang'=>1]);
        $ids=[];
        foreach ([[$public,$room,'2026-11-15','19:00:00'],[$hidden,$room,'2026-11-16','19:00:00'],[$public,$inactive,'2026-11-16','19:00:00']] as $index=>[$movie,$roomId,$date,$time]) {
            $show=DB::table('suat_chieus')->insertGetId(['id_phim'=>$movie,'id_phong_chieu'=>$roomId,'ngay_chieu'=>$date,
                'thoi_gian_bat_dau'=>$time,'thoi_gian_ket_thuc'=>'21:00:00','tinh_trang'=>1]);
            $ids[]=DB::table('ves')->insertGetId(['ma_ve'=>'INELIGIBLE-'.$index,'id_suat_chieu'=>$show,'id_don_hang'=>0,
                'ten_ghe'=>'A1','gia_ve'=>75000,'ma_loai_ghe'=>'ghe_thuong','tinh_trang'=>1,'is_check_in'=>0]);
        }
        $before=DB::table('ves')->whereIn('id',$ids)->orderBy('id')->get()->toJson();
        app(DemoCustomerOrdersService::class)->seed(self::PASSWORD);
        $this->assertSame($before,DB::table('ves')->whereIn('id',$ids)->orderBy('id')->get()->toJson());
        $this->assertNoExternalEffects();
    }

    private function assertOrderConsistent(DonHang $order): void
    {
        $tickets=DB::table('ves')->where('id_don_hang',$order->id)->get();
        $items=DB::table('chi_tiet_dich_vus')->where('id_don_hang',$order->id)->get();
        foreach ($items as $item) {
            $this->assertSame((int)$item->don_gia*(int)$item->so_luong,(int)$item->thanh_tien);
            if ((int)$item->trang_thai_chuan_bi === 3) $this->assertNotNull($item->nhan_luc);
        }
        $serviceAmount=(int)$items->sum('thanh_tien');
        if ($order->daHuy()) {
            $this->assertCount(0,$tickets);
            $snapshot=$order->du_lieu_ve_huy;
            $this->assertIsArray($snapshot);
            $this->assertGreaterThanOrEqual(1,count($snapshot));
            $this->assertLessThanOrEqual(4,count($snapshot));
            $ticketAmount=array_sum(array_column($snapshot,'gia_ve'));
            foreach ($snapshot as $saved) {
                $ticket=DB::table('ves')->find($saved['id']);
                $this->assertNotSame($order->id,(int)$ticket->id_don_hang);
            }
            $this->assertSame(0,(int)$order->is_thanh_toan);
            $this->assertNotNull($order->huy_luc);
            $this->assertNotEmpty($order->ly_do_huy);
        } else {
            $this->assertGreaterThanOrEqual(1,$tickets->count());
            $this->assertLessThanOrEqual(4,$tickets->count());
            $this->assertCount(1,$tickets->pluck('id_suat_chieu')->unique());
            $ticketAmount=(int)$tickets->sum('gia_ve');
            foreach ($tickets as $ticket) $this->assertSame($order->daThanhToan()?2:1,(int)$ticket->tinh_trang);
            if ($order->daThanhToan()) {
                $this->assertSame(1,(int)$order->is_thanh_toan);
                $this->assertSame((int)floor($order->tien_thuc_nhan/10000),(int)$order->diem_tich_luy_da_cong);
            } else {
                $this->assertSame(0,(int)$order->is_thanh_toan);
                $this->assertGreaterThan(0,$order->soGiayConLaiThanhToan());
                $this->assertLessThanOrEqual(1800,$order->soGiayConLaiThanhToan());
            }
        }
        $this->assertSame($ticketAmount+$serviceAmount,(int)$order->tong_tien);
        $this->assertSame((int)$order->tong_tien-(int)$order->giam_gia,(int)$order->tien_thuc_nhan);
    }

    private function snapshot(): string
    {
        $data=[];
        foreach(['khach_hangs','don_hangs','ves','dich_vus','chi_tiet_dich_vus','suat_chieus'] as $table) $data[$table]=DB::table($table)->orderBy('id')->get()->all();
        return hash('sha256',json_encode($data,JSON_THROW_ON_ERROR));
    }

    private function assertNoExternalEffects(): void
    {
        Http::assertNothingSent(); Mail::assertNothingSent(); Bus::assertNothingDispatched(); Queue::assertNothingPushed();
    }
}

import axios from "axios";
import apiUrl from "../utils/api";
import { createToaster } from "@meforma/vue-toaster";
const toaster = createToaster({ position: "top-right" });
const STAFF_ALLOWED_PATHS = [
    "/admin/dashboard",
    "/admin/don-hang",
    "/admin/sepay-doi-soat",
    "/admin/quet-ve",
];
const MANAGER_ROLE_ID = 2;
const MANAGER_RESTRICTED_PATHS = [
    "/admin/phan-quyen",
    "/admin/audit-log",
];

function isStaffAllowedPath(path) {
    return STAFF_ALLOWED_PATHS.includes(path) || path.startsWith("/admin/in-ve/");
}

function isManagerRestrictedPath(path) {
    return MANAGER_RESTRICTED_PATHS.includes(path);
}

export default function (to, from, next) {
    var token = localStorage.getItem("key_admin");
    axios
        .get(apiUrl("admin/check-token"), {
            headers: {
                Authorization: "Bearer " + token,
            },
        })
        .then((res) => {
            if (res.data.status) {
                const permissionIds = (res.data.permission_ids || []).map((id) => Number(id));
                const isMaster = !!res.data.is_master;
                const roleId = Number(res.data.role_id || 0);
                const roleName = res.data.role_name || (isMaster ? "Admin" : "Nhân viên");
                const isManager = !!res.data.is_manager || roleId === MANAGER_ROLE_ID;

                localStorage.setItem("ho_va_ten", res.data.ho_ten);
                localStorage.setItem("check_admin", res.data.status);
                localStorage.setItem("admin_is_master", isMaster ? "1" : "0");
                localStorage.setItem("admin_role_id", String(roleId || ""));
                localStorage.setItem("admin_role_name", roleName);
                localStorage.setItem("admin_is_manager", isManager ? "1" : "0");
                localStorage.setItem("admin_permissions", JSON.stringify(permissionIds));

                const requiredPermission = to.meta?.permission;

                if (!isMaster && isManagerRestrictedPath(to.path)) {
                    toaster.error("Bạn không có quyền truy cập chức năng này.");
                    next("/admin/dashboard");
                    return;
                }

                if (requiredPermission && !isMaster) {
                    if (isManager) {
                        if (!permissionIds.includes(Number(requiredPermission))) {
                            toaster.error("Bạn không có quyền truy cập chức năng này.");
                            next("/admin/dashboard");
                            return;
                        }
                    } else if (!isStaffAllowedPath(to.path)) {
                        toaster.error("Bạn không có quyền truy cập chức năng này.");
                        next("/admin/dashboard");
                        return;
                    }
                }

                if (!requiredPermission && !isMaster && !isManager && to.path.startsWith("/admin/") && to.path !== "/admin/profile") {
                    toaster.error("Bạn không có quyền truy cập chức năng này.");
                    next("/admin/dashboard");
                    return;
                }

                next();
            } else {
                toaster.error(res.data.message);
                next("/admin/dang-nhap");
            }
        })
        .catch(() => {
            toaster.error("Phiên đăng nhập không hợp lệ.");
            next("/admin/dang-nhap");
        });
}

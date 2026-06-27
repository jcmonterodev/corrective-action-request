export interface UserRow {
    id: number;
    email: string;
    full_name: string;
    permission_name: string | null;
    user_permission_id: number | null;
}

export interface UserDetail extends UserRow {
    firstname: string;
    middlename: string | null;
    lastname: string;
    extension: string | null;
}

export interface PermissionOption {
    id: number;
    name: string;
}
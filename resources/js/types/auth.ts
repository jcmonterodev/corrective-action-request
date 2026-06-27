export type User = {
    id: number;
    name: string;
    username: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    employee?: Employee;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

export type Employee = {
    id: number;
    lastname: string;
    firstname: string;
    middlename?: string;
    extension?: string;
}

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};

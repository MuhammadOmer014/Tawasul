/** What a user may do. Mirrors the UserRole enum on the server. */
export type UserRole = 'super_admin' | 'company_admin' | 'member' | 'user';

export type User = {
    id: number;
    name: string;
    email: string;
    username: string | null;
    role: UserRole;
    blocked_at: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

/** The props every Inertia page receives. */
export type SharedProps = {
    auth: Auth;
};

/* @chisel-passkeys */
export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
/* @end-chisel-passkeys */

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};

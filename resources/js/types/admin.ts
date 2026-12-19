/** A card as it appears in the admin register. */
export type AdminCard = {
    id: number;
    serial: string;
    type: string;
    status: 'pending' | 'active' | 'blocked';
    statusLabel: string;
    issuedToName: string | null;
    issuedToEmail: string | null;
    holder: { id: number; name: string; email: string } | null;
    issuedBy: string | null;
    profileCount: number;
    activatedAt: string | null;
    createdAt: string | null;
};

/** A profile sitting on a card. */
export type AdminCardProfile = {
    id: number;
    name: string;
    title: string | null;
    type: string;
    isActive: boolean;
};

/** One page of results from a Laravel paginator. */
export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
};

/** An option in a select or filter control. */
export type Option = {
    value: string;
    label: string;
};

/** A company as it appears in the admin register. */
export type AdminCompany = {
    id: number;
    name: string;
    slug: string;
    industry: string | null;
    size: string | null;
    website: string | null;
    owner: { id: number; name: string; email: string } | null;
    memberCount: number;
    departmentCount: number;
    profileCount: number;
    createdAt: string | null;
};

/** A company with the people, departments and profiles inside it. */
export type AdminCompanyDetail = AdminCompany & {
    members: {
        id: number;
        userId: number;
        name: string | null;
        email: string | null;
        isBlocked: boolean;
        role: string;
        jobTitle: string | null;
        department: string | null;
        joinedAt: string | null;
    }[];
    departments: { id: number; name: string; profileCount: number }[];
    profiles: {
        id: number;
        name: string;
        title: string | null;
        isActive: boolean;
    }[];
};

/** A profile as it appears in the admin register. */
export type AdminProfile = {
    id: number;
    code: string;
    publicUrl: string;
    name: string;
    title: string | null;
    type: string;
    avatarUrl: string | null;
    isActive: boolean;
    owner: { id: number; name: string; username: string | null } | null;
    card: { id: number; serial: string } | null;
    company: string | null;
    reviewCount: number;
    inquiryCount: number;
    appointmentCount: number;
    createdAt: string | null;
};

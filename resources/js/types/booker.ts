/** A booking as the person who made it sees it. */
export type BookerBooking = {
    id: number;
    status: 'pending' | 'confirmed' | 'cancelled' | 'completed' | string;
    service: string | null;
    date: string;
    time: string;
    with: {
        name: string;
        avatarUrl: string | null;
        url: string;
    };
    canCancel: boolean;
    googleCalendarUrl: string | null;
    manageUrl: string;
    cancelUrl: string;
};

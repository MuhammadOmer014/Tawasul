import type { StoryViewer } from '@/components/owner/story-viewers';
import type { ProfileKey } from '@/lib/public-profile-routes';

/** The same address, on each provider a device might prefer. */
export type MapUrls = {
    google: string;
    apple: string;
};

/** A way to reach the owner beyond the primary email and phone. */
export type PublicProfileContact = {
    id: number;
    type: string;
    label: string | null;
    value: string;
    maps: MapUrls | null;
};

export type Directions = MapUrls & {
    embed: string;
    /** An exact pin rather than a written address. */
    pinned: boolean;
};

export type PublicProfile = {
    name: string;
    username: string | null;
    key: ProfileKey;
    title: string | null;
    category: string | null;
    companyName: string | null;
    companyLogoUrl: string | null;
    about: string | null;
    location: string | null;
    maps: MapUrls | null;
    /** Routes from the visitor's own location, and a map to show. */
    directions: Directions | null;
    isAvailable: boolean;
    avatarUrl: string | null;
    avatarBackground: string | null;
    email: string | null;
    phone: string | null;
    vcardUrl: string;
};

/** A social provider offered on the sign-in sheet. */
export type SocialProvider = {
    key: string;
    label: string;
    configured: boolean;
};

/** A dialling code offered in a phone field. */
export type PhoneCountry = {
    iso: string;
    dial: string;
    label: string;
};

/** Someone browsing a card who has signed in to comment or review. */
export type Visitor = {
    name: string;
    avatarUrl: string | null;
};

/** A cell in the booking calendar, padding days included. */
export type BookingDay = {
    date: string;
    day: number;
    inMonth: boolean;
    isToday: boolean;
    available: boolean;
};

/** One bookable time on a chosen day. */
export type BookingSlot = {
    time: string;
    label: string;
    available: boolean;
};

export type PublicProfileLink = {
    platform: string;
    label: string;
    url: string;
};

export type PublicProfileHour = {
    day: string;
    summary: string;
    isClosed: boolean;
};

export type PublicProfileProject = {
    id: number;
    name: string;
    description: string | null;
    url: string | null;
    colour: string | null;
    icon: string | null;
    initial: string;
};

export type PublicProfileMedium = {
    id: number;
    type: 'image' | 'video' | 'file';
    title: string;
    source: string | null;
    duration: string | null;
    fileSize: string | null;
    extension: string | null;
};

export type PublicProfileStory = {
    id: number;
    author: string;
    shortName: string;
    caption: string | null;
    imageUrl: string | null;
    /** Whether this viewer has already watched it: the strip drops its ring. */
    seen: boolean;
    /** Times it has been watched, by everyone. */
    views: number;
    /** Who watched it: sent only to the profile's owner, null for everyone else. */
    audience: {
        viewers: number;
        views: number;
        viewerList: StoryViewer[];
    } | null;
};

export type PublicProfilePostComment = {
    id: number;
    author: string;
    body: string;
    date: string | null;
};

export type PublicProfilePost = {
    id: number;
    caption: string;
    imageUrl: string | null;
    likes: number;
    isLiked: boolean;
    isSaved: boolean;
    date: string | null;
    comments: PublicProfilePostComment[];
};

export type PublicProfileReview = {
    id: number;
    author: string;
    rating: number;
    comment: string;
    date: string | null;
};

export type PublicProfileReviews = {
    average: number;
    total: number;
    distribution: Record<string, number>;
    items: PublicProfileReview[];
};

/** A product or service in the profile's shop. */
export type PublicOffering = {
    id: number;
    type: 'product' | 'service';
    name: string;
    description: string | null;
    price: string | null;
    currency: string | null;
    durationMinutes: number | null;
    imageUrl: string | null;
    /** The main picture, more pictures, then the video, in that order. */
    media: OfferingMedia[];
};

/** One slide of a product's gallery. */
export type OfferingMedia = {
    type: 'image' | 'file' | 'embed';
    url: string;
};

/** What the visitor just ordered, flashed back after the order goes in. */
export type OrderPlaced = {
    item: string;
    quantity: number;
    email: string;
};

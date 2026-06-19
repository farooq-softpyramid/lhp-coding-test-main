export interface EventImage {
    src: string;
    alt: string;
}

export interface EventVisual {
    id: string;
    type: string;
    status: string;
    title: string;
    description: string;
    venue: string;
    location: {
        label: string;
        city: string;
        country: string;
        timezone: string;
        latitude: number | null;
        longitude: number | null;
    };
    starts_at: {
        timestamp: number;
        iso: string;
        date: string;
        time: string;
        label: string;
    };
    images: EventImage[];
    price: {
        currency: string;
        min: number;
    };
    attendees_count: number;
}

export interface EventVisualFilters {
    from: string;
    to: string;
    location: string;
    type: string;
}

export interface EventVisualPayload {
    data: EventVisual[];
    current_page: number;
    last_page: number;
    total: number;
}

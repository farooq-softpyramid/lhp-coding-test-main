<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, Check, Loader2, Mail, MapPin, Search, Ticket, Users } from '@lucide/vue';
import { computed, onMounted, reactive, ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { EventVisual, EventVisualFilters, EventVisualPayload } from '@/types';

const props = defineProps<{
    filters: EventVisualFilters;
    locations: string[];
    types: string[];
}>();

const filters = reactive<EventVisualFilters>({ ...props.filters });
const events = ref<EventVisual[]>([]);
const page = ref(1);
const lastPage = ref(1);
const total = ref(0);
const loading = ref(false);
const selectedEventId = ref<string | null>(null);
const message = ref('');

const attendee = reactive({
    name: '',
    email: '',
});

const hasMore = computed(() => page.value < lastPage.value);
const featured = computed(() => events.value[0] ?? null);

function csrfToken() {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

function params(nextPage = 1) {
    const search = new URLSearchParams({ page: String(nextPage) });

    if (filters.from) {
        search.set('from', filters.from);
    }

    if (filters.to) {
        search.set('to', filters.to);
    }

    if (filters.location) {
        search.set('location', filters.location);
    }

    if (filters.type) {
        search.set('type', filters.type);
    }

    return search;
}

async function load(nextPage = 1) {
    loading.value = true;

    try {
        const response = await fetch(`/events/visuals/data?${params(nextPage).toString()}`, {
            headers: { Accept: 'application/json' },
        });
        const payload = (await response.json()) as EventVisualPayload;

        events.value = nextPage === 1 ? payload.data : [...events.value, ...payload.data];
        page.value = payload.current_page;
        lastPage.value = payload.last_page;
        total.value = payload.total;
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    selectedEventId.value = null;
    message.value = '';
    load(1);
}

function openAttendance(event: EventVisual) {
    selectedEventId.value = event.id;
    message.value = '';
}

async function submitAttendance(event: EventVisual) {
    message.value = '';

    const response = await fetch(`/events/${event.id}/attendees`, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: JSON.stringify(attendee),
    });
    const payload = (await response.json()) as { message: string; attendees_count?: number };

    message.value = payload.message;

    if (response.ok && payload.attendees_count !== undefined) {
        event.attendees_count = payload.attendees_count;
        attendee.name = '';
        attendee.email = '';
    }
}

onMounted(() => load());
</script>

<template>
    <Head title="Event Visuals 1" />

    <main class="min-h-screen bg-zinc-50 text-zinc-950 dark:bg-zinc-950 dark:text-zinc-50">
        <section class="border-b bg-white px-4 py-5 dark:border-zinc-800 dark:bg-zinc-900 sm:px-6">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
                <div>
                    <p class="text-sm font-medium text-teal-700 dark:text-teal-300">Event Visuals 1</p>
                    <h1 class="mt-1 text-3xl font-semibold tracking-normal">Browse live events</h1>
                    <p class="mt-2 max-w-2xl text-sm text-zinc-600 dark:text-zinc-300">
                        {{ total.toLocaleString() }} published events with local images, city-aware times, and attendance registration.
                    </p>
                </div>

                <form class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="applyFilters">
                    <label class="text-xs font-medium text-zinc-600 dark:text-zinc-300">
                        From
                        <input v-model="filters.from" type="date" class="mt-1 h-10 w-full rounded-md border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950" />
                    </label>
                    <label class="text-xs font-medium text-zinc-600 dark:text-zinc-300">
                        To
                        <input v-model="filters.to" type="date" class="mt-1 h-10 w-full rounded-md border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950" />
                    </label>
                    <label class="text-xs font-medium text-zinc-600 dark:text-zinc-300">
                        Location
                        <select v-model="filters.location" class="mt-1 h-10 w-full rounded-md border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="">All cities</option>
                            <option v-for="location in locations" :key="location" :value="location">{{ location }}</option>
                        </select>
                    </label>
                    <label class="text-xs font-medium text-zinc-600 dark:text-zinc-300">
                        Type
                        <select v-model="filters.type" class="mt-1 h-10 w-full rounded-md border border-zinc-300 bg-white px-3 text-sm capitalize dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="">All types</option>
                            <option v-for="type in types" :key="type" :value="type">{{ type }}</option>
                        </select>
                    </label>
                    <Button type="submit" class="mt-5 h-10 gap-2">
                        <Search class="size-4" />
                        Filter
                    </Button>
                </form>
            </div>
        </section>

        <section v-if="featured" class="grid gap-5 px-4 py-5 sm:px-6 lg:grid-cols-[1.3fr_0.7fr]">
            <div class="overflow-hidden rounded-lg border bg-white shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900">
                <img :src="featured.images[0]?.src" :alt="featured.images[0]?.alt" class="h-80 w-full object-cover" />
                <div class="grid gap-4 p-5 lg:grid-cols-[1fr_auto] lg:items-end">
                    <div>
                        <div class="flex flex-wrap gap-2 text-xs font-medium">
                            <span class="rounded-full bg-teal-100 px-3 py-1 text-teal-800 dark:bg-teal-900 dark:text-teal-100">{{ featured.type }}</span>
                            <span class="rounded-full bg-zinc-100 px-3 py-1 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ featured.starts_at.date }}</span>
                        </div>
                        <h2 class="mt-3 text-2xl font-semibold">{{ featured.title }}</h2>
                        <p class="mt-2 max-w-3xl text-sm text-zinc-600 dark:text-zinc-300">{{ featured.description }}</p>
                    </div>
                    <Button type="button" class="gap-2" @click="openAttendance(featured)">
                        <Ticket class="size-4" />
                        Join list
                    </Button>
                </div>
            </div>

            <aside class="rounded-lg border bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold">Featured details</h2>
                <dl class="mt-4 grid gap-4 text-sm">
                    <div class="flex gap-3">
                        <CalendarDays class="mt-0.5 size-4 text-teal-700 dark:text-teal-300" />
                        <div>
                            <dt class="font-medium">Date and time</dt>
                            <dd class="text-zinc-600 dark:text-zinc-300">{{ featured.starts_at.label }}</dd>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <MapPin class="mt-0.5 size-4 text-teal-700 dark:text-teal-300" />
                        <div>
                            <dt class="font-medium">Location</dt>
                            <dd class="text-zinc-600 dark:text-zinc-300">{{ featured.location.label }}</dd>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <Users class="mt-0.5 size-4 text-teal-700 dark:text-teal-300" />
                        <div>
                            <dt class="font-medium">Attendees</dt>
                            <dd class="text-zinc-600 dark:text-zinc-300">{{ featured.attendees_count }} people interested</dd>
                        </div>
                    </div>
                </dl>
            </aside>
        </section>

        <section class="grid gap-4 px-4 pb-8 sm:px-6 md:grid-cols-2 xl:grid-cols-3">
            <article v-for="event in events" :key="event.id" class="overflow-hidden rounded-lg border bg-white shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900">
                <div class="relative">
                    <img :src="event.images[0]?.src" :alt="event.images[0]?.alt" class="h-48 w-full object-cover" />
                    <img :src="event.images[1]?.src" :alt="event.images[1]?.alt" class="absolute bottom-3 right-3 h-16 w-24 rounded-md border-2 border-white object-cover shadow dark:border-zinc-900" />
                </div>
                <div class="space-y-4 p-4">
                    <div>
                        <div class="flex items-center justify-between gap-3 text-xs font-medium">
                            <span class="capitalize text-teal-700 dark:text-teal-300">{{ event.type }}</span>
                            <span>{{ event.price.min === 0 ? 'Free' : `${event.price.currency} ${event.price.min.toFixed(0)}+` }}</span>
                        </div>
                        <h2 class="mt-2 line-clamp-2 text-lg font-semibold">{{ event.title }}</h2>
                        <p class="mt-2 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-300">{{ event.description }}</p>
                    </div>

                    <div class="grid gap-2 text-sm text-zinc-600 dark:text-zinc-300">
                        <p class="flex gap-2"><CalendarDays class="mt-0.5 size-4 shrink-0" />{{ event.starts_at.label }}</p>
                        <p class="flex gap-2"><MapPin class="mt-0.5 size-4 shrink-0" />{{ event.location.label }}</p>
                        <p class="flex gap-2"><Users class="mt-0.5 size-4 shrink-0" />{{ event.attendees_count }} attending</p>
                    </div>

                    <div class="flex gap-2">
                        <Button type="button" class="flex-1 gap-2" @click="openAttendance(event)">
                            <Ticket class="size-4" />
                            Attend
                        </Button>
                        <Button as-child variant="outline">
                            <Link :href="`/events/${event.id}`">Details</Link>
                        </Button>
                    </div>

                    <form v-if="selectedEventId === event.id" class="grid gap-2 rounded-md border bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-950" @submit.prevent="submitAttendance(event)">
                        <input v-model="attendee.name" required placeholder="Name" class="h-10 rounded-md border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" />
                        <input v-model="attendee.email" required type="email" placeholder="Email" class="h-10 rounded-md border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" />
                        <Button type="submit" class="gap-2">
                            <Mail class="size-4" />
                            Confirm
                        </Button>
                        <p v-if="message" class="flex gap-2 text-xs text-teal-700 dark:text-teal-300"><Check class="size-4" />{{ message }}</p>
                    </form>
                </div>
            </article>
        </section>

        <div class="flex justify-center px-4 pb-10">
            <Button v-if="hasMore" type="button" variant="outline" :disabled="loading" class="gap-2" @click="load(page + 1)">
                <Loader2 v-if="loading" class="size-4 animate-spin" />
                Load more
            </Button>
            <p v-else-if="!loading" class="text-sm text-zinc-500">End of results</p>
        </div>
    </main>
</template>

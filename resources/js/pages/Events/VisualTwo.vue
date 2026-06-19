<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarClock, Check, CircleDot, Loader2, Mail, MapPinned, Search, Ticket, Users } from '@lucide/vue';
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

const groupedEvents = computed(() => {
    const groups = new Map<string, EventVisual[]>();

    for (const event of events.value) {
        const group = groups.get(event.starts_at.date) ?? [];
        group.push(event);
        groups.set(event.starts_at.date, group);
    }

    return Array.from(groups.entries()).map(([date, items]) => ({ date, items }));
});

const cityCounts = computed(() => {
    const counts = new Map<string, number>();

    for (const event of events.value) {
        counts.set(event.location.city, (counts.get(event.location.city) ?? 0) + 1);
    }

    return Array.from(counts.entries())
        .map(([city, count]) => ({ city, count }))
        .sort((a, b) => b.count - a.count)
        .slice(0, 6);
});

const hasMore = computed(() => page.value < lastPage.value);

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
    <Head title="Event Visuals 2" />

    <main class="min-h-screen bg-stone-50 text-stone-950 dark:bg-zinc-950 dark:text-zinc-50">
        <section class="border-b bg-white px-4 py-5 dark:border-zinc-800 dark:bg-zinc-900 sm:px-6">
            <div class="grid gap-5 xl:grid-cols-[1fr_auto] xl:items-end">
                <div>
                    <p class="text-sm font-medium text-rose-700 dark:text-rose-300">Event Visuals 2</p>
                    <h1 class="mt-1 text-3xl font-semibold tracking-normal">Agenda by city and time</h1>
                    <p class="mt-2 text-sm text-stone-600 dark:text-zinc-300">{{ total.toLocaleString() }} upcoming published events in chronological order.</p>
                </div>

                <form class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5" @submit.prevent="applyFilters">
                    <input v-model="filters.from" type="date" class="h-10 rounded-md border border-stone-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950" />
                    <input v-model="filters.to" type="date" class="h-10 rounded-md border border-stone-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950" />
                    <select v-model="filters.location" class="h-10 rounded-md border border-stone-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="">All cities</option>
                        <option v-for="location in locations" :key="location" :value="location">{{ location }}</option>
                    </select>
                    <select v-model="filters.type" class="h-10 rounded-md border border-stone-300 bg-white px-3 text-sm capitalize dark:border-zinc-700 dark:bg-zinc-950">
                        <option value="">All types</option>
                        <option v-for="type in types" :key="type" :value="type">{{ type }}</option>
                    </select>
                    <Button type="submit" class="gap-2">
                        <Search class="size-4" />
                        Search
                    </Button>
                </form>
            </div>
        </section>

        <section class="grid gap-6 px-4 py-6 sm:px-6 xl:grid-cols-[280px_1fr]">
            <aside class="h-fit rounded-lg border bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-center gap-2">
                    <MapPinned class="size-5 text-rose-700 dark:text-rose-300" />
                    <h2 class="text-sm font-semibold">Active cities</h2>
                </div>
                <div class="mt-5 grid gap-3">
                    <button
                        v-for="city in cityCounts"
                        :key="city.city"
                        type="button"
                        class="flex items-center justify-between rounded-md border border-stone-200 px-3 py-2 text-left text-sm transition hover:border-rose-300 hover:bg-rose-50 dark:border-zinc-800 dark:hover:bg-zinc-800"
                        @click="filters.location = city.city; applyFilters()"
                    >
                        <span>{{ city.city }}</span>
                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs dark:bg-zinc-800">{{ city.count }}</span>
                    </button>
                </div>
            </aside>

            <div class="space-y-8">
                <section v-for="group in groupedEvents" :key="group.date" class="relative">
                    <div class="sticky top-0 z-10 mb-4 flex items-center gap-3 bg-stone-50 py-2 dark:bg-zinc-950">
                        <CalendarClock class="size-5 text-rose-700 dark:text-rose-300" />
                        <h2 class="text-xl font-semibold">{{ group.date }}</h2>
                    </div>

                    <div class="relative space-y-4 border-l border-stone-300 pl-5 dark:border-zinc-800">
                        <article v-for="event in group.items" :key="event.id" class="relative rounded-lg border bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md dark:border-zinc-800 dark:bg-zinc-900">
                            <CircleDot class="absolute -left-[31px] top-6 size-5 bg-stone-50 text-rose-700 dark:bg-zinc-950 dark:text-rose-300" />

                            <div class="grid gap-4 lg:grid-cols-[180px_1fr_auto]">
                                <img :src="event.images[0]?.src" :alt="event.images[0]?.alt" class="h-32 w-full rounded-md object-cover lg:w-[180px]" />

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                                        <span class="rounded-full bg-rose-100 px-2.5 py-1 capitalize text-rose-800 dark:bg-rose-950 dark:text-rose-100">{{ event.type }}</span>
                                        <span class="rounded-full bg-stone-100 px-2.5 py-1 dark:bg-zinc-800">{{ event.starts_at.time }}</span>
                                    </div>
                                    <h3 class="mt-2 text-lg font-semibold">{{ event.title }}</h3>
                                    <p class="mt-1 line-clamp-2 text-sm text-stone-600 dark:text-zinc-300">{{ event.description }}</p>
                                    <div class="mt-3 grid gap-1 text-sm text-stone-600 dark:text-zinc-300">
                                        <p class="flex gap-2"><MapPinned class="mt-0.5 size-4 shrink-0" />{{ event.location.label }}</p>
                                        <p class="flex gap-2"><Users class="mt-0.5 size-4 shrink-0" />{{ event.attendees_count }} attending</p>
                                    </div>
                                </div>

                                <div class="flex min-w-36 flex-col gap-2 lg:items-end">
                                    <Button type="button" class="gap-2" @click="selectedEventId = selectedEventId === event.id ? null : event.id">
                                        <Ticket class="size-4" />
                                        Attend
                                    </Button>
                                    <Button as-child variant="outline">
                                        <Link :href="`/events/${event.id}`">Details</Link>
                                    </Button>
                                </div>
                            </div>

                            <form v-if="selectedEventId === event.id" class="mt-4 grid gap-2 rounded-md border bg-stone-50 p-3 dark:border-zinc-800 dark:bg-zinc-950 sm:grid-cols-[1fr_1fr_auto]" @submit.prevent="submitAttendance(event)">
                                <input v-model="attendee.name" required placeholder="Name" class="h-10 rounded-md border border-stone-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" />
                                <input v-model="attendee.email" required type="email" placeholder="Email" class="h-10 rounded-md border border-stone-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-900" />
                                <Button type="submit" class="gap-2">
                                    <Mail class="size-4" />
                                    Confirm
                                </Button>
                                <p v-if="message" class="flex gap-2 text-xs text-rose-700 dark:text-rose-300 sm:col-span-3"><Check class="size-4" />{{ message }}</p>
                            </form>
                        </article>
                    </div>
                </section>

                <div class="flex justify-center pb-8">
                    <Button v-if="hasMore" type="button" variant="outline" :disabled="loading" class="gap-2" @click="load(page + 1)">
                        <Loader2 v-if="loading" class="size-4 animate-spin" />
                        Load next dates
                    </Button>
                    <p v-else-if="!loading" class="text-sm text-stone-500">End of agenda</p>
                </div>
            </div>
        </section>
    </main>
</template>

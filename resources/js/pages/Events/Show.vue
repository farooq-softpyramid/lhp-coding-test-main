<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, Check, Mail, MapPin, Ticket, Users } from '@lucide/vue';
import { reactive, ref } from 'vue';
import { Button } from '@/components/ui/button';
import type { EventVisual } from '@/types';

interface Attendee {
    id: number;
    name: string;
    email: string;
    created_at: string;
}

interface EventDetail {
    id: string;
    attendees_count: number;
    attendees: Attendee[];
}

const props = defineProps<{
    event: EventDetail;
    summary: EventVisual;
}>();

const attendee = reactive({
    name: '',
    email: '',
});
const message = ref('');
const attendeesCount = ref(props.event.attendees_count);

function csrfToken() {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

async function submitAttendance() {
    message.value = '';

    const response = await fetch(`/events/${props.event.id}/attendees`, {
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
        attendeesCount.value = payload.attendees_count;
        attendee.name = '';
        attendee.email = '';
    }
}
</script>

<template>
    <Head :title="summary.title" />

    <main class="min-h-screen bg-zinc-50 text-zinc-950 dark:bg-zinc-950 dark:text-zinc-50">
        <section class="grid gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[1.1fr_0.9fr]">
            <div class="overflow-hidden rounded-lg border bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <img :src="summary.images[0]?.src" :alt="summary.images[0]?.alt" class="h-80 w-full object-cover" />
                <div class="p-5">
                    <Link href="/events" class="text-sm text-teal-700 hover:underline dark:text-teal-300">Back to events</Link>
                    <h1 class="mt-3 text-3xl font-semibold tracking-normal">{{ summary.title }}</h1>
                    <p class="mt-3 text-zinc-600 dark:text-zinc-300">{{ summary.description }}</p>
                </div>
            </div>

            <aside class="space-y-4">
                <div class="rounded-lg border bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <h2 class="text-sm font-semibold">Event details</h2>
                    <dl class="mt-4 grid gap-4 text-sm">
                        <div class="flex gap-3">
                            <CalendarDays class="mt-0.5 size-4 text-teal-700 dark:text-teal-300" />
                            <div>
                                <dt class="font-medium">Date and time</dt>
                                <dd class="text-zinc-600 dark:text-zinc-300">{{ summary.starts_at.label }}</dd>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <MapPin class="mt-0.5 size-4 text-teal-700 dark:text-teal-300" />
                            <div>
                                <dt class="font-medium">Location</dt>
                                <dd class="text-zinc-600 dark:text-zinc-300">{{ summary.location.label }}</dd>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <Users class="mt-0.5 size-4 text-teal-700 dark:text-teal-300" />
                            <div>
                                <dt class="font-medium">Attendees</dt>
                                <dd class="text-zinc-600 dark:text-zinc-300">{{ attendeesCount }} people interested</dd>
                            </div>
                        </div>
                    </dl>
                </div>

                <form class="rounded-lg border bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900" @submit.prevent="submitAttendance">
                    <h2 class="flex items-center gap-2 text-sm font-semibold"><Ticket class="size-4" />Join attendee list</h2>
                    <div class="mt-4 grid gap-3">
                        <input v-model="attendee.name" required placeholder="Name" class="h-10 rounded-md border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950" />
                        <input v-model="attendee.email" required type="email" placeholder="Email" class="h-10 rounded-md border border-zinc-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950" />
                        <Button type="submit" class="gap-2">
                            <Mail class="size-4" />
                            Confirm attendance
                        </Button>
                        <p v-if="message" class="flex gap-2 text-xs text-teal-700 dark:text-teal-300"><Check class="size-4" />{{ message }}</p>
                    </div>
                </form>

                <div class="rounded-lg border bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
                    <h2 class="text-sm font-semibold">Recent attendees</h2>
                    <ul class="mt-4 divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                        <li v-for="person in event.attendees" :key="person.id" class="flex items-center justify-between py-2">
                            <span>{{ person.name }}</span>
                            <span class="text-xs text-zinc-500">{{ person.email }}</span>
                        </li>
                        <li v-if="event.attendees.length === 0" class="py-2 text-zinc-500">No attendees yet.</li>
                    </ul>
                </div>
            </aside>
        </section>
    </main>
</template>

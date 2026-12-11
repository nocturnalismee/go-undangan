<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Ringkasan',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage();
const greetingName = computed(
    () => page.props.auth.user?.name.split(' ')[0] ?? '',
);
const currentDate = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'full',
    timeZone: 'Asia/Jakarta',
}).format(new Date());

const summaryItems = [
    { label: 'Undangan aktif', note: 'Menunggu workspace' },
    { label: 'Daftar tamu', note: 'Tamu akan dikelola di sini' },
    { label: 'Konfirmasi hadir', note: 'RSVP belum tersedia' },
    { label: 'Layanan', note: 'Tagihan belum tersedia' },
];

const invitationSteps = [
    'Pilih desain undangan',
    'Lengkapi cerita dan detail acara',
    'Bagikan tautan kepada tamu',
];
</script>

<template>
    <Head title="Ringkasan" />

    <main class="min-h-full px-4 py-7 sm:px-7 lg:px-10 lg:py-10">
        <div class="mx-auto max-w-7xl space-y-9">
            <header
                class="flex flex-col gap-5 border-b border-border pb-7 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <p
                        class="mb-3 flex items-center gap-2 text-[0.68rem] font-semibold tracking-[0.18em] text-primary uppercase"
                    >
                        <span class="h-px w-5 bg-accent-foreground"></span>
                        Studio undangan digital
                    </p>
                    <h1
                        class="font-display text-4xl leading-[1.05] tracking-tight text-foreground sm:text-5xl"
                    >
                        Selamat datang<span v-if="greetingName">,</span>
                        <em class="font-normal text-primary">{{
                            greetingName
                        }}</em>
                    </h1>
                    <p class="mt-3 text-sm text-muted-foreground">
                        {{ currentDate }}
                    </p>
                </div>
                <div
                    class="inline-flex w-fit items-center gap-2 border border-border bg-card px-3 py-2 text-xs text-muted-foreground"
                >
                    <span
                        class="size-1.5 rounded-full bg-accent-foreground"
                    ></span>
                    Ruang kerja siap digunakan
                </div>
            </header>

            <section
                class="grid gap-5 lg:grid-cols-[1.2fr_0.8fr]"
                aria-labelledby="workspace-title"
            >
                <div
                    class="relative flex min-h-64 flex-col justify-between overflow-hidden bg-primary p-7 text-primary-foreground sm:p-9"
                >
                    <div
                        class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full border border-primary-foreground/15"
                    ></div>
                    <div
                        class="pointer-events-none absolute -top-14 -right-7 size-52 rounded-full border border-primary-foreground/15"
                    ></div>
                    <div class="relative">
                        <p
                            class="text-[0.65rem] font-semibold tracking-[0.18em] text-primary-foreground/75 uppercase"
                        >
                            Go Undangan
                        </p>
                        <h2
                            id="workspace-title"
                            class="mt-6 max-w-xl font-display text-3xl leading-tight sm:text-4xl"
                        >
                            Cerita istimewa dimulai dari sebuah undangan.
                        </h2>
                        <p
                            class="mt-4 max-w-lg text-sm leading-6 text-primary-foreground/80"
                        >
                            Kelola tema, detail acara, tamu, dan konfirmasi
                            kehadiran dalam satu ruang kerja.
                        </p>
                    </div>
                    <p
                        class="relative mt-8 border-t border-primary-foreground/20 pt-4 text-xs tracking-wide text-primary-foreground/75"
                    >
                        Alur pembuatan undangan akan muncul di sini setelah
                        workspace disiapkan.
                    </p>
                </div>

                <aside
                    class="flex min-h-64 flex-col justify-between border border-border bg-card p-7 sm:p-9"
                    aria-label="Pratinjau undangan"
                >
                    <div class="flex items-center justify-between">
                        <p
                            class="text-[0.65rem] font-semibold tracking-[0.18em] text-muted-foreground uppercase"
                        >
                            Pratinjau studio
                        </p>
                        <span
                            class="border border-border px-2 py-1 text-[0.6rem] tracking-[0.12em] text-muted-foreground uppercase"
                            >Kosong</span
                        >
                    </div>
                    <div
                        class="mx-auto w-full max-w-xs border-y border-border py-6 text-center"
                    >
                        <p
                            class="text-[0.6rem] tracking-[0.2em] text-accent-foreground uppercase"
                        >
                            Hari bahagia
                        </p>
                        <p
                            class="mt-3 font-display text-3xl text-primary italic"
                        >
                            Nama pasangan
                        </p>
                        <div
                            class="mx-auto my-4 h-px w-10 bg-accent-foreground/60"
                        ></div>
                        <p class="text-xs tracking-wide text-muted-foreground">
                            Detail acara tampil setelah undangan dibuat
                        </p>
                    </div>
                    <div
                        class="flex items-center justify-between text-[0.65rem] tracking-[0.12em] text-muted-foreground uppercase"
                    >
                        <span>Theme.json</span>
                        <span>Draft</span>
                    </div>
                </aside>
            </section>

            <section aria-labelledby="overview-title">
                <div
                    class="mb-4 flex items-end justify-between border-b border-border pb-3"
                >
                    <div>
                        <p
                            class="text-[0.62rem] font-semibold tracking-[0.18em] text-accent-foreground uppercase"
                        >
                            Ringkasan
                        </p>
                        <h2
                            id="overview-title"
                            class="mt-1 font-display text-2xl text-foreground"
                        >
                            Aktivitas undangan
                        </h2>
                    </div>
                    <span class="text-xs text-muted-foreground"
                        >Belum ada data</span
                    >
                </div>
                <div
                    class="grid divide-y divide-border border-y border-border sm:grid-cols-2 sm:divide-x sm:divide-y-0 lg:grid-cols-4"
                >
                    <article
                        v-for="item in summaryItems"
                        :key="item.label"
                        class="px-4 py-5 first:pl-0 sm:px-5 lg:px-6"
                    >
                        <p class="text-xs text-muted-foreground">
                            {{ item.label }}
                        </p>
                        <p class="mt-3 font-display text-3xl text-foreground">
                            —
                        </p>
                        <p class="mt-1 text-[0.68rem] text-muted-foreground">
                            {{ item.note }}
                        </p>
                    </article>
                </div>
            </section>

            <section
                class="grid gap-6 border-b border-border pb-8 md:grid-cols-[0.8fr_1.2fr]"
                aria-labelledby="steps-title"
            >
                <div>
                    <p
                        class="text-[0.62rem] font-semibold tracking-[0.18em] text-accent-foreground uppercase"
                    >
                        Mulai di sini
                    </p>
                    <h2
                        id="steps-title"
                        class="mt-2 max-w-sm font-display text-3xl leading-tight text-foreground"
                    >
                        Tiga langkah menuju hari istimewa.
                    </h2>
                </div>
                <ol class="divide-y divide-border border-y border-border">
                    <li
                        v-for="(step, index) in invitationSteps"
                        :key="step"
                        class="flex items-center gap-4 py-4"
                    >
                        <span
                            class="font-display text-lg text-accent-foreground italic"
                            >0{{ index + 1 }}</span
                        >
                        <span class="text-sm text-foreground">{{ step }}</span>
                        <span
                            class="ml-auto text-[0.6rem] tracking-[0.12em] text-muted-foreground uppercase"
                            >Segera</span
                        >
                    </li>
                </ol>
            </section>
        </div>
    </main>
</template>

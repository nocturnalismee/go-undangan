<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

const name = usePage().props.name;
</script>

<template>
    <div class="flex min-w-0 items-center gap-2">
        <div
            class="flex aspect-square size-9 shrink-0 items-center justify-center rounded-sm bg-sidebar-primary text-sidebar-primary-foreground"
        >
            <span class="font-display text-xl leading-none font-semibold"
                >g</span
            >
        </div>
        <div class="grid min-w-0 flex-1 text-left text-sm">
            <span class="truncate leading-tight font-semibold">{{ name }}</span>
            <span
                class="truncate text-[0.58rem] tracking-[0.12em] text-muted-foreground uppercase"
                >Digital invitation studio</span
            >
        </div>
    </div>
</template>

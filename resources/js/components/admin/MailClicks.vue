<script setup lang="ts">
import { computed } from 'vue';
import { adminPartners as copy } from '@/content/partners';
import { formatMoment } from '@/lib/format';
import type { LinkVisitRow } from '@/types';

const props = defineProps<{ visits: LinkVisitRow[] }>();

/* The server sends them newest open first; the rest by ref. */
const opened = computed(() => props.visits.filter((visit) => visit.opens));
const unopened = computed(() =>
    props.visits
        .filter((visit) => !visit.opens)
        .map((visit) => visit.ref)
        .join(', '),
);
</script>

<!-- Plain links from pitch mails, «?von=<ref>»: which were opened, and when last. -->
<template>
    <section class="mail-clicks">
        <div class="partner-demo-summary">
            <h2 class="font-semibold">{{ copy.clicksTitle }}</h2>
            <p class="caption">
                {{ copy.clicksSummary(opened.length, visits.length) }}
            </p>
        </div>
        <ul v-if="opened.length" class="flex flex-col">
            <li v-for="visit in opened" :key="visit.ref" class="mail-click-row">
                <span class="partner-code">{{ visit.ref }}</span>
                <span class="caption text-brand">{{
                    copy.clicksRow(
                        visit.opens,
                        formatMoment(visit.last ?? '', 'de-CH'),
                    )
                }}</span>
            </li>
        </ul>
        <p v-if="unopened" class="caption">
            {{ copy.clicksUnopened }} {{ unopened }}
        </p>
    </section>
</template>

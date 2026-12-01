<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import PageMasthead from '@/components/PageMasthead.vue';
import MailClicks from '@/components/admin/MailClicks.vue';
import PartnerCreateForm from '@/components/admin/PartnerCreateForm.vue';
import PartnerImportForm from '@/components/admin/PartnerImportForm.vue';
import PartnerEditDialog from '@/components/admin/PartnerEditDialog.vue';
import PartnerRow from '@/components/admin/PartnerRow.vue';
import { adminPartners as copy } from '@/content/partners';
import { index } from '@/routes/admin/partners';
import type { AdminPartner, LinkVisitRow, PartnerType } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Partner', href: index() }] },
});

const props = defineProps<{
    partners: AdminPartner[];
    link_visits: LinkVisitRow[];
}>();

const types: Record<PartnerType, string> = {
    venue: 'Location',
    photographer: 'Fotograf:in',
    planner: 'Planer:in',
};

const editing = ref<AdminPartner | null>(null);

/* Who looked at their demo (spec 2026-12-01-demo-opens): a count, and on request first. */
const venues = computed(() => props.partners.filter((p) => p.demo_seen));
const opened = computed(
    () => venues.value.filter((p) => p.demo_seen?.opens).length,
);
const openedFirst = ref(false);
const lastOpened = (partner: AdminPartner) =>
    partner.demo_seen?.last ? Date.parse(partner.demo_seen.last) : 0;
const listed = computed(() =>
    openedFirst.value
        ? [...props.partners].sort((a, b) => lastOpened(b) - lastOpened(a))
        : props.partners,
);
</script>

<!-- The team's partners: open an account or a prospect, pitch a demo, correct it. -->
<template>
    <Head :title="copy.title" />

    <div class="app-page admin-page">
        <PageMasthead :title="copy.title" :lede="copy.lede" />

        <PartnerCreateForm :types="types" />
        <PartnerImportForm />

        <MailClicks v-if="link_visits.length" :visits="link_visits" />

        <div v-if="venues.length" class="partner-demo-summary">
            <p class="caption">
                {{ copy.demoSummary(opened, venues.length) }}
            </p>
            <button
                type="button"
                class="witness-action"
                @click="openedFirst = !openedFirst"
            >
                {{ openedFirst ? copy.demoByName : copy.demoOpenedFirst }}
            </button>
        </div>

        <p v-if="!partners.length" class="admin-empty">{{ copy.empty }}</p>
        <ul v-else class="admin-ledger">
            <PartnerRow
                v-for="partner in listed"
                :key="partner.id"
                :partner="partner"
                @edit="editing = partner"
            />
        </ul>

        <PartnerEditDialog
            v-if="editing"
            :key="editing.id"
            :partner="editing"
            :types="types"
            :open="true"
            @update:open="(value) => !value && (editing = null)"
        />
    </div>
</template>

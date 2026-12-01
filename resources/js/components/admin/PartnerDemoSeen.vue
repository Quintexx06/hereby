<script setup lang="ts">
import { computed } from 'vue';
import { adminPartners as copy } from '@/content/partners';
import { formatMoment } from '@/lib/format';
import type { DemoSeen } from '@/types';

const props = defineProps<{ seen: DemoSeen }>();

const line = computed(() =>
    props.seen.opens && props.seen.last
        ? copy.demoSeen(
              props.seen.opens,
              formatMoment(props.seen.last, 'de-CH'),
          )
        : copy.demoUnseen,
);
</script>

<!-- Did the prospect look at its demo? Opened ones stand out in the brand colour. -->
<template>
    <p class="caption" :class="{ 'text-brand': seen.opens }">
        {{ line }}
        <template v-if="seen.replied"> · {{ copy.demoReplied }}</template>
    </p>
</template>

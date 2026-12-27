<script setup>
import { formatNumber, longDay, shortDay } from '@/utils/format.js';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    daily: { type: Array, default: () => [] },
});

const ranges = [
    { value: 7, label: '7 j' },
    { value: 14, label: '14 j' },
    { value: 30, label: '30 j' },
];
const range = ref(14);
const active = ref(null);
const wrap = ref(null);
const width = ref(640);
let observer = null;

onMounted(() => {
    if (!wrap.value || typeof ResizeObserver === 'undefined') return;
    observer = new ResizeObserver((entries) => {
        const next = Math.round(entries[0].contentRect.width);
        if (next > 0) width.value = Math.max(260, next);
    });
    observer.observe(wrap.value);
});

onBeforeUnmount(() => observer?.disconnect());

const PAD = { left: 32, right: 10, top: 14, bottom: 26 };
const HEIGHT = 210;

const series = computed(() => props.daily.slice(-range.value));

const niceMax = computed(() => {
    const raw = Math.max(1, ...series.value.map((day) => Math.max(day.responses, day.views)));
    if (raw <= 4) return raw;
    const magnitude = Math.pow(10, Math.floor(Math.log10(raw)));
    return Math.ceil(raw / magnitude) * magnitude;
});

const ticks = computed(() => {
    const max = niceMax.value;
    return [...new Set([max, Math.round(max / 2), 0])];
});

const plot = computed(() => {
    const innerW = Math.max(1, width.value - PAD.left - PAD.right);
    const innerH = HEIGHT - PAD.top - PAD.bottom;
    const baseY = PAD.top + innerH;
    const count = series.value.length;
    const points = series.value.map((day, index) => {
        const x = count <= 1 ? PAD.left + innerW / 2 : PAD.left + (index * innerW) / (count - 1);
        return {
            ...day,
            x,
            y: baseY - (day.responses / niceMax.value) * innerH,
            yViews: baseY - (day.views / niceMax.value) * innerH,
        };
    });
    const line = (key) => points.map((p, i) => `${i === 0 ? 'M' : 'L'}${p.x.toFixed(1)},${p[key].toFixed(1)}`).join(' ');
    const first = points[0];
    const last = points[points.length - 1];
    const area = points.length
        ? `${line('y')} L${last.x.toFixed(1)},${baseY} L${first.x.toFixed(1)},${baseY} Z`
        : '';
    const bandWidth = count > 1 ? innerW / (count - 1) : innerW;
    return { points, baseY, innerW, innerH, respLine: line('y'), viewsLine: line('yViews'), area, bandWidth };
});

const xLabelIndexes = computed(() => {
    const count = series.value.length;
    if (count === 0) return [];
    return [...new Set([0, Math.floor((count - 1) / 2), count - 1])];
});

const totals = computed(() => {
    const responses = series.value.reduce((sum, day) => sum + day.responses, 0);
    const views = series.value.reduce((sum, day) => sum + day.views, 0);
    const best = series.value.reduce((top, day) => (day.responses > (top?.responses ?? -1) ? day : top), null);
    return { responses, views, best, average: series.value.length ? Math.round((responses / series.value.length) * 10) / 10 : 0 };
});

const activeDay = computed(() => (active.value === null ? null : plot.value.points[active.value] || null));

const tooltipStyle = computed(() => {
    if (!activeDay.value) return {};
    const pct = Math.min(84, Math.max(16, (activeDay.value.x / width.value) * 100));
    return { left: `${pct}%` };
});

function setRange(value) {
    range.value = value;
    active.value = null;
}
</script>

<template>
    <section class="q-card q-card-compact sm:p-5" aria-labelledby="trend-title">
        <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
            <div class="min-w-0">
                <h2 id="trend-title" class="q-section">Activité des réponses</h2>
                <p class="q-hint mt-0.5">Réponses reçues et vues des questionnaires sur la période.</p>
            </div>
            <div class="q-seg" role="group" aria-label="Période du graphique">
                <button
                    v-for="option in ranges"
                    :key="option.value"
                    type="button"
                    class="q-seg-item"
                    :aria-pressed="range === option.value ? 'true' : 'false'"
                    @click="setRange(option.value)"
                >
                    {{ option.label }}
                </button>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-[12px] leading-4 text-[var(--muted)]">
            <span class="inline-flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-[var(--accent)]" aria-hidden="true"></span>
                Réponses
            </span>
            <span class="inline-flex items-center gap-2">
                <span class="h-0.5 w-4 border-t-2 border-dashed border-[var(--muted)]" aria-hidden="true"></span>
                Vues
            </span>
        </div>

        <div ref="wrap" class="relative mt-2">
            <svg
                class="block w-full"
                :viewBox="`0 0 ${width} ${HEIGHT}`"
                :height="HEIGHT"
                role="img"
                :aria-label="`Graphique : ${totals.responses} réponses et ${totals.views} vues sur ${range} jours`"
                @mouseleave="active = null"
            >
                <defs>
                    <linearGradient id="trend-area" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="var(--accent)" stop-opacity="0.32" />
                        <stop offset="100%" stop-color="var(--accent)" stop-opacity="0.02" />
                    </linearGradient>
                </defs>

                <g aria-hidden="true">
                    <template v-for="tick in ticks" :key="tick">
                        <line
                            :x1="PAD.left"
                            :x2="width - PAD.right"
                            :y1="PAD.top + plot.innerH - (tick / niceMax) * plot.innerH"
                            :y2="PAD.top + plot.innerH - (tick / niceMax) * plot.innerH"
                            stroke="var(--line)"
                            stroke-width="1"
                            :stroke-dasharray="tick === 0 ? '' : '3 4'"
                        />
                        <text
                            :x="PAD.left - 8"
                            :y="PAD.top + plot.innerH - (tick / niceMax) * plot.innerH + 4"
                            text-anchor="end"
                            fill="var(--muted)"
                            font-size="11"
                            class="q-num"
                        >
                            {{ tick }}
                        </text>
                    </template>

                    <template v-if="plot.points.length">
                        <path :d="plot.area" fill="url(#trend-area)" />
                        <path
                            :d="plot.viewsLine"
                            fill="none"
                            stroke="var(--muted)"
                            stroke-width="1.5"
                            stroke-dasharray="4 4"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                        <path
                            :d="plot.respLine"
                            fill="none"
                            stroke="var(--accent)"
                            stroke-width="2.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </template>

                    <template v-for="(point, index) in plot.points" :key="point.date">
                        <line
                            v-if="active === index"
                            :x1="point.x"
                            :x2="point.x"
                            :y1="PAD.top"
                            :y2="plot.baseY"
                            stroke="var(--line-strong)"
                            stroke-width="1"
                        />
                        <circle
                            v-if="series.length <= 14 || index === active || point.responses > 0"
                            :cx="point.x"
                            :cy="point.y"
                            :r="active === index ? 4.5 : 2.5"
                            fill="var(--surface)"
                            stroke="var(--accent)"
                            :stroke-width="active === index ? 2.5 : 1.8"
                        />
                        <rect
                            :x="point.x - plot.bandWidth / 2"
                            :y="PAD.top"
                            :width="Math.max(6, plot.bandWidth)"
                            :height="plot.innerH"
                            fill="transparent"
                            @mouseenter="active = index"
                            @touchstart.passive="active = index"
                        />
                    </template>

                    <template v-for="index in xLabelIndexes" :key="`x-${index}`">
                        <text
                            v-if="plot.points[index]"
                            :x="plot.points[index].x"
                            :y="HEIGHT - 6"
                            :text-anchor="index === 0 ? 'start' : index === series.length - 1 ? 'end' : 'middle'"
                            fill="var(--muted)"
                            font-size="11"
                        >
                            {{ shortDay(plot.points[index].date) }}
                        </text>
                    </template>
                </g>
            </svg>

            <div
                v-if="activeDay"
                class="pointer-events-none absolute top-1 z-10 -translate-x-1/2 rounded-[10px] border border-[var(--line-strong)] bg-[var(--surface-2)] px-3 py-2 text-[12px] leading-4 text-[var(--ink)] shadow-[var(--shadow)]"
                :style="tooltipStyle"
                role="status"
            >
                <span class="block font-semibold capitalize">{{ longDay(activeDay.date) }}</span>
                <span class="q-num mt-1 block text-[var(--muted)]">
                    {{ activeDay.responses }} réponse{{ activeDay.responses > 1 ? 's' : '' }} · {{ activeDay.views }} vue{{ activeDay.views > 1 ? 's' : '' }}
                </span>
            </div>

            <p
                v-if="totals.responses === 0 && totals.views === 0"
                class="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 text-center text-[13px] leading-[18px] text-[var(--muted)]"
            >
                Aucune activité sur les {{ range }} derniers jours.
            </p>
        </div>

        <table class="sr-only">
            <caption>Détail quotidien des réponses et des vues</caption>
            <thead>
                <tr><th scope="col">Jour</th><th scope="col">Réponses</th><th scope="col">Vues</th></tr>
            </thead>
            <tbody>
                <tr v-for="day in series" :key="day.date">
                    <th scope="row">{{ day.date }}</th>
                    <td>{{ day.responses }}</td>
                    <td>{{ day.views }}</td>
                </tr>
            </tbody>
        </table>

        <dl class="q-divider mt-2 grid grid-cols-2 gap-x-4 gap-y-3 pt-4 sm:grid-cols-4">
            <div>
                <dt class="text-[12px] leading-4 text-[var(--muted)]">Réponses ({{ range }} j)</dt>
                <dd class="q-num mt-0.5 text-[18px] font-semibold leading-6 text-[var(--ink)]">{{ formatNumber(totals.responses) }}</dd>
            </div>
            <div>
                <dt class="text-[12px] leading-4 text-[var(--muted)]">Vues ({{ range }} j)</dt>
                <dd class="q-num mt-0.5 text-[18px] font-semibold leading-6 text-[var(--ink)]">{{ formatNumber(totals.views) }}</dd>
            </div>
            <div>
                <dt class="text-[12px] leading-4 text-[var(--muted)]">Moyenne / jour</dt>
                <dd class="q-num mt-0.5 text-[18px] font-semibold leading-6 text-[var(--ink)]">{{ totals.average }}</dd>
            </div>
            <div class="min-w-0">
                <dt class="text-[12px] leading-4 text-[var(--muted)]">Meilleur jour</dt>
                <dd class="mt-0.5 truncate text-[14px] font-semibold leading-6 text-[var(--ink)]">
                    <template v-if="totals.best && totals.best.responses > 0">
                        {{ shortDay(totals.best.date) }}
                        <span class="q-num font-normal text-[var(--muted)]">· {{ totals.best.responses }}</span>
                    </template>
                    <span v-else class="font-normal text-[var(--muted)]">—</span>
                </dd>
            </div>
        </dl>
    </section>
</template>

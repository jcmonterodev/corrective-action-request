<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue';

const showScrollBtn = ref(false);

const handleScroll = () => {
    const scrollContainer = document.querySelector('.overflow-y-auto');
    const scrollTop = scrollContainer ? scrollContainer.scrollTop : window.scrollY;
    showScrollBtn.value = scrollTop > 100;
};

const scrollToTop = () => {
    const scrollContainer = document.querySelector('.overflow-y-auto') ?? document.documentElement;
    const start = scrollContainer.scrollTop || window.scrollY;
    const duration = 500;
    let startTime: number | null = null;

    const easeInOutCubic = (t: number) =>
        t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;

    const step = (timestamp: number) => {
        if (!startTime) startTime = timestamp;
        const elapsed = timestamp - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = easeInOutCubic(progress);

        if (scrollContainer === document.documentElement) {
            window.scrollTo(0, start * (1 - eased));
        } else {
            scrollContainer.scrollTop = start * (1 - eased);
        }

        if (progress < 1) requestAnimationFrame(step);
    };

    requestAnimationFrame(step);
};

onMounted(() => window.addEventListener('scroll', handleScroll, true));
onUnmounted(() => window.removeEventListener('scroll', handleScroll, true));
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="scale-95 opacity-0"
            enter-to-class="scale-100 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="scale-100 opacity-100"
            leave-to-class="scale-95 opacity-0"
        >
            <div v-show="showScrollBtn" class="fixed bottom-6 right-6 z-[99999] group">
                <span
                    class="absolute bottom-16 left-1/2 -translate-x-1/2 whitespace-nowrap rounded bg-gray-900 dark:bg-gray-700 px-2.5 py-1 text-xs text-white opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none shadow-lg"
                >
                    Scroll to top
                </span>
                <button
                    type="button"
                    @click="scrollToTop"
                    class="flex h-12 w-12 items-center justify-center rounded-full bg-green-600 text-white shadow-xl hover:bg-green-700 hover:scale-105 active:scale-95 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900 transition"
                    aria-label="Scroll to top"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="2.5" stroke="currentColor" class="w-5 h-5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
                    </svg>
                </button>
            </div>
        </Transition>
    </Teleport>
</template>
<!-- components/FlashToast.vue -->
<script setup lang="ts">
import { onMounted, ref } from 'vue';

import { usePage } from '@inertiajs/vue3';

interface Toast {
  id: number;
  type: 'success' | 'error' | 'warning' | 'info';
  title: string;
  message: string;
  duration: number;
}

const toasts = ref<Toast[]>([]);
let counter = 0;

const page = usePage();

const icons = {
  success: 'ti-circle-check',
  error: 'ti-circle-x',
  warning: 'ti-alert-triangle',
  info: 'ti-info-circle',
};

function addToast(type: Toast['type'], message: string, duration = 10000) {
  const titles = { success: 'Success', error: 'Error', warning: 'Warning', info: 'Info' };
  const id = ++counter;
  toasts.value.unshift({ id, type, title: titles[type], message, duration });
  setTimeout(() => dismiss(id), duration);
}

function dismiss(id: number) {
  toasts.value = toasts.value.filter(t => t.id !== id);
}


onMounted(() => {
  const flash = page.props.flash as any;
  if (!flash) return;

  if (flash.success) addToast('success', flash.success);
  if (flash.error) addToast('error', flash.error);
  if (flash.warning) addToast('warning', flash.warning);
  if (flash.info) addToast('info', flash.info);
});
</script>

<template>
  <div class="toast-stack" aria-live="polite" aria-label="Notifications">
    <TransitionGroup name="toast">
      <div v-for="t in toasts" :key="t.id" :class="['toast', t.type]">
        <div class="toast-icon">
          <i :class="['ti', icons[t.type]]" aria-hidden="true" />
        </div>
        <div class="toast-body">
          <p class="toast-title">{{ t.title }}</p>
          <p class="toast-msg">{{ t.message }}</p>
        </div>
        <button class="toast-close" aria-label="Dismiss" @click="dismiss(t.id)">
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M18 6 6 18M6 6l12 12" />
          </svg>
        </button>
        <div class="toast-bar" :style="{ animationDuration: t.duration + 'ms' }" />
      </div>
    </TransitionGroup>
  </div>
</template>

<style scoped>
/* ── Stack ── */
.toast-stack {
  position: fixed;
  top: 1.25rem;
  right: 1.25rem;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 10px;
  pointer-events: none;
}

/* ── Toast base ── */
.toast {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 14px 16px;
  border-radius: 12px;
  min-width: 300px;
  max-width: 380px;
  overflow: hidden;
  pointer-events: auto;

  /* light mode */
  background: #ffffff;
  border: 1px solid #e5e7eb;
  box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08), 0 1px 4px rgba(0, 0, 0, 0.04);
}

/* dark mode */
:global(.dark) .toast {
  background: #1f2937;
  border-color: #374151;
  box-shadow: 0 4px 24px rgba(0, 0, 0, 0.4), 0 1px 4px rgba(0, 0, 0, 0.2);
}

/* ── Icon bubble ── */
.toast-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  flex-shrink: 0;
}

/* ── Body ── */
.toast-body {
  flex: 1;
  min-width: 0;
}

.toast-title {
  font-size: 13px;
  font-weight: 600;
  margin: 0 0 2px;
  line-height: 1.4;
}

.toast-msg {
  font-size: 12px;
  margin: 0;
  line-height: 1.5;
  /* light */
  color: #6b7280;
}

:global(.dark) .toast-msg {
  color: #9ca3af;
}

/* ── Close button ── */
.toast-close {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  border-radius: 6px;
  background: none;
  border: none;
  cursor: pointer;
  padding: 0;
  flex-shrink: 0;
  margin-top: 1px;
  transition: background 0.15s, color 0.15s;
  color: #9ca3af;
}

.toast-close:hover {
  background: #f3f4f6;
  color: #111827;
}

:global(.dark) .toast-close {
  color: #6b7280;
}

:global(.dark) .toast-close:hover {
  background: #374151;
  color: #f9fafb;
}

/* ── Progress bar ── */
.toast-bar {
  position: absolute;
  bottom: 0;
  left: 0;
  height: 3px;
  width: 100%;
  animation: shrink linear forwards;
  border-radius: 0 0 12px 12px;
}

@keyframes shrink {
  from {
    width: 100%;
  }

  to {
    width: 0%;
  }
}

/* ════ SUCCESS ════ */
.toast.success .toast-icon {
  background: #dcfce7;
  color: #16a34a;
}

.toast.success .toast-title {
  color: #15803d;
}

.toast.success .toast-bar {
  background: #16a34a;
}

:global(.dark) .toast.success .toast-icon {
  background: #14532d;
  color: #4ade80;
}

:global(.dark) .toast.success .toast-title {
  color: #4ade80;
}

:global(.dark) .toast.success .toast-bar {
  background: #4ade80;
}

/* ════ ERROR ════ */
.toast.error .toast-icon {
  background: #fee2e2;
  color: #dc2626;
}

.toast.error .toast-title {
  color: #b91c1c;
}

.toast.error .toast-bar {
  background: #dc2626;
}

:global(.dark) .toast.error .toast-icon {
  background: #450a0a;
  color: #f87171;
}

:global(.dark) .toast.error .toast-title {
  color: #f87171;
}

:global(.dark) .toast.error .toast-bar {
  background: #f87171;
}

/* ════ WARNING ════ */
.toast.warning .toast-icon {
  background: #fef3c7;
  color: #d97706;
}

.toast.warning .toast-title {
  color: #b45309;
}

.toast.warning .toast-bar {
  background: #d97706;
}

:global(.dark) .toast.warning .toast-icon {
  background: #451a03;
  color: #fbbf24;
}

:global(.dark) .toast.warning .toast-title {
  color: #fbbf24;
}

:global(.dark) .toast.warning .toast-bar {
  background: #fbbf24;
}

/* ════ INFO ════ */
.toast.info .toast-icon {
  background: #dbeafe;
  color: #2563eb;
}

.toast.info .toast-title {
  color: #1d4ed8;
}

.toast.info .toast-bar {
  background: #2563eb;
}

:global(.dark) .toast.info .toast-icon {
  background: #1e3a5f;
  color: #60a5fa;
}

:global(.dark) .toast.info .toast-title {
  color: #60a5fa;
}

:global(.dark) .toast.info .toast-bar {
  background: #60a5fa;
}

/* ════ Transitions ════ */
.toast-enter-active {
  animation: slideIn 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}

.toast-leave-active {
  animation: slideOut 0.25s ease-in forwards;
}

@keyframes slideIn {
  from {
    transform: translateX(110%);
    opacity: 0;
  }

  to {
    transform: translateX(0);
    opacity: 1;
  }
}

@keyframes slideOut {
  from {
    transform: translateX(0);
    opacity: 1;
  }

  to {
    transform: translateX(110%);
    opacity: 0;
  }
}
</style>
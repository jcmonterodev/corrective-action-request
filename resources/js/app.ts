import type { Component, DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { toast } from 'vue-sonner';

import { createInertiaApp, router } from '@inertiajs/vue3';

import { initializeTheme } from './composables/useAppearance';

import '../css/app.css';
import 'vue-sonner/style.css';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import {
  AlertCircleIcon, AlertTriangle, ArrowLeft, ArrowRight, BarChart2,
  Bell, BookOpen, Building2, Calendar, Check, CheckCircle,
  ChevronDown, ChevronRight, ChevronsUpDown,
  ChevronUp, CircleCheck, CirclePlus,
  CircleX, ClipboardList, Clock, Download, Edit, Ellipsis,
  Eye, FileText, Filter, Info, Layers,
  Loader2, LogOut, Mail, Pencil,
  Plus, RefreshCw, Save,
  Search, Settings, ShieldCheck, Trash2, TriangleAlert,
  Upload, User, X, XCircle,
} from 'lucide-vue-next';

const appName = import.meta.env.VITE_APP_NAME || 'CAR';

// --- Router loading toast ---
let toastId: string | number | null = null;
let delayTimer: number | null = null;

router.on('start', () => {
  delayTimer = window.setTimeout(() => {
    toastId = toast.loading('Loading...', {
      icon: () => h(Loader2, { class: 'animate-spin h-5 w-5 text-black dark:text-white' }),
    });
  }, 300);
});

router.on('finish', () => {
  if (delayTimer) {
    clearTimeout(delayTimer);
    delayTimer = null;
  }
  if (toastId) {
    toast.dismiss(toastId);
    toastId = null;
  }
});

// --- Icons ---
const icons: Record<string, Component> = {
  AlertTriangle, AlertCircleIcon, ArrowLeft, ArrowRight, BarChart2,
  Bell, BookOpen, Building2, Calendar, Check, CheckCircle,
  ChevronDown, ChevronRight, ChevronsUpDown,
  ChevronUp, CircleCheck, CirclePlus,
  CircleX, ClipboardList, Clock, Download, Edit, Ellipsis,
  Eye, FileText, Filter, Info, Layers,
  Loader2, LogOut, Mail, Plus, RefreshCw, Save,
  Search, Settings, ShieldCheck, Trash2, TriangleAlert,
  Upload, User, X, XCircle, Pencil,
};

// --- App ---
createInertiaApp({
  title: (title) => (title ? `${title} - ${appName}` : appName),

  resolve: (name) =>
    resolvePageComponent(
      `./pages/${name}.vue`,
      import.meta.glob<DefineComponent>('./pages/**/*.vue'),
    ),

  setup({ el, App, props, plugin }) {
    // Initialize theme before mount to prevent flash
    initializeTheme();

    const app = createApp({ render: () => h(App, props) });

    app.use(plugin);

    // Register Lucide icons globally
    for (const [key, component] of Object.entries(icons)) {
      if (!app.component(key)) {
        app.component(key, component as Component);
      }
    }

    // Register shadcn/ui components globally
    const shadcnComponents = import.meta.glob('./components/ui/**/*.vue', { eager: true });

    for (const path in shadcnComponents) {
      const comp = shadcnComponents[path] as { default?: Component & { name?: string } };
      const fileName = path.split('/').pop()?.replace('.vue', '');
      const name = fileName ?? comp.default?.name;

      if (name && !app.component(name)) {
        app.component(name, comp.default as Component);
      }
    }

    app.mount(el);
  },

  progress: false,
});
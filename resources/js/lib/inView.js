/**
 * Spuštění animace, až se prvek poprvé ukáže na obrazovce (graf historie cen, R198). S omezeným
 * pohybem (prefers-reduced-motion) a bez IntersectionObserver je prvek rovnou v konečném stavu.
 *
 * @author Roman Hlaváček
 * @created 2026-12-15
 */
import { prefersReducedMotion } from '@/lib/scroll';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/** Jaká část prvku musí být vidět, než se animace spustí — dřív by ji člověk prošvihl. */
const VISIBLE_SHARE = 0.35;

/**
 * Ukázal se už prvek? Po prvním zobrazení zůstane true.
 *
 * @param {import('vue').Ref<HTMLElement|null>} element
 * @returns {import('vue').Ref<boolean>}
 */
export function useInView(element) {
    const visible = ref(false);
    let observer = null;

    onMounted(() => {
        if (!element.value || prefersReducedMotion() || !('IntersectionObserver' in window)) {
            visible.value = true;

            return;
        }
        observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    visible.value = true;
                    observer.disconnect();
                }
            },
            { threshold: VISIBLE_SHARE },
        );
        observer.observe(element.value);
    });

    onBeforeUnmount(() => observer?.disconnect());

    return visible;
}

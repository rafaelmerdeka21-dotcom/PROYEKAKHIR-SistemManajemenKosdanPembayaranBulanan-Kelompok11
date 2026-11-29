import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

gsap.registerPlugin(ScrollTrigger);

function splitHeadingIntoWords(heading) {
    const walker = document.createTreeWalker(heading, NodeFilter.SHOW_TEXT, {
        acceptNode(textNode) {
            if (!textNode.textContent?.trim()) {
                return NodeFilter.FILTER_REJECT;
            }

            return textNode.parentElement?.closest('.material-symbols-outlined, [aria-hidden="true"]')
                ? NodeFilter.FILTER_REJECT
                : NodeFilter.FILTER_ACCEPT;
        },
    });
    const textNodes = [];

    while (walker.nextNode()) {
        textNodes.push(walker.currentNode);
    }

    const words = [];

    for (const textNode of textNodes) {
        const segment = document.createElement('span');
        segment.className = 'word-reveal__segment';
        const fragment = document.createDocumentFragment();
        const parts = textNode.textContent.match(/\s+|[^\s]+/g) ?? [];

        for (const part of parts) {
            if (/^\s+$/.test(part)) {
                fragment.append(document.createTextNode(part));
                continue;
            }

            const word = document.createElement('span');
            word.className = 'word-reveal__word';
            word.textContent = part;
            words.push(word);
            fragment.append(word);
        }

        segment.append(fragment);
        textNode.replaceWith(segment);
    }

    return words;
}

function getHeadingWords(heading) {
    const existingWords = heading.querySelectorAll('.word-reveal__word');

    if (existingWords.length > 0) {
        return Array.from(existingWords);
    }

    return splitHeadingIntoWords(heading);
}

export function initializeScrollEffects() {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let lenis = null;
    let lenisTicker = null;
    let headingContext = null;

    function stopEffects() {
        headingContext?.revert();
        headingContext = null;

        if (lenisTicker) {
            gsap.ticker.remove(lenisTicker);
            lenisTicker = null;
        }

        lenis?.destroy();
        lenis = null;
    }

    function startEffects() {
        if (reducedMotion.matches) {
            return;
        }

        if (!lenis) {
            lenis = new Lenis({
                anchors: true,
                autoRaf: false,
                lerp: 0.1,
                prevent: (node) => Boolean(
                    document.querySelector('dialog:modal')
                    || node.closest('dialog, [data-lenis-prevent], .desktop-navigation__links, .mobile-navigation, .overflow-y-auto, .overflow-auto')
                ),
            });
            lenis.on('scroll', ScrollTrigger.update);
            lenisTicker = (time) => lenis?.raf(time * 1000);
            gsap.ticker.add(lenisTicker);
            gsap.ticker.lagSmoothing(0);
        }

        if (headingContext) {
            return;
        }

        const headings = Array.from(document.querySelectorAll('main h1, main h2'))
            .filter((heading) => !heading.closest('[hidden], .hidden, [aria-hidden="true"]'));
        const revealCards = Array.from(document.querySelectorAll('main [data-reveal-card]'))
            .filter((card) => !card.closest('[hidden], .hidden, [aria-hidden="true"]'));

        headingContext = gsap.context(() => {
            if (revealCards.length > 0) {
                gsap.set(revealCards, { autoAlpha: 0, y: 18 });
                ScrollTrigger.batch(revealCards, {
                    start: 'top 92%',
                    once: true,
                    onEnter: (batch) => gsap.to(batch, {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.48,
                        ease: 'power2.out',
                        stagger: 0.09,
                        overwrite: true,
                    }),
                });
            }

            for (const heading of headings) {
                const words = getHeadingWords(heading);

                if (words.length === 0) {
                    continue;
                }

                gsap.fromTo(
                    words,
                    { autoAlpha: 0, y: 14 },
                    {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.58,
                        ease: 'power3.out',
                        stagger: 0.035,
                        scrollTrigger: {
                            trigger: heading,
                            start: 'top 88%',
                            once: true,
                        },
                    },
                );
            }
        });

        ScrollTrigger.refresh();
    }

    function handleMotionPreferenceChange() {
        if (reducedMotion.matches) {
            stopEffects();
            return;
        }

        startEffects();
    }

    function handleVisibilityChange() {
        if (!lenisTicker) {
            return;
        }

        if (document.hidden) {
            gsap.ticker.remove(lenisTicker);
            return;
        }

        gsap.ticker.add(lenisTicker);
        ScrollTrigger.refresh();
    }

    reducedMotion.addEventListener('change', handleMotionPreferenceChange);
    document.addEventListener('visibilitychange', handleVisibilityChange);
    startEffects();

    return () => {
        reducedMotion.removeEventListener('change', handleMotionPreferenceChange);
        document.removeEventListener('visibilitychange', handleVisibilityChange);
        stopEffects();
    };
}

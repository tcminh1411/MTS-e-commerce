// Run only in Chrome DevTools on the page being measured.
(() => {
    const observe = (type, report) => {
        if (!PerformanceObserver.supportedEntryTypes.includes(type)) return;
        const observer = new PerformanceObserver(list => list.getEntries().forEach(report));
        observer.observe({ type, buffered: true });
    };
    observe('largest-contentful-paint', entry => {
        const url = entry.url || entry.element?.currentSrc;
        const resource = url && performance.getEntriesByName(url).at(-1);
        console.log('LCP candidate (ms)', Math.round(entry.startTime), entry.element, url || 'text', {
            loading: entry.element?.loading, priority: entry.element?.fetchPriority,
            requestStart: resource?.startTime, responseEnd: resource?.responseEnd,
            transferBytes: resource?.transferSize
        });
    });
    observe('longtask', e => console.log('Long task (ms)', Math.round(e.startTime), Math.round(e.duration)));
    observe('long-animation-frame', e => {
        if (!e.scripts?.length) return;
        console.table(e.scripts.map(s => ({
            start: Math.round(s.startTime), ms: Math.round(s.duration),
            url: s.sourceURL, fn: s.sourceFunctionName, invoker: s.invoker
        })));
    });
    for (const a of document.getAnimations()) {
        const properties = Object.keys(a.effect?.getKeyframes()?.[0] || {})
            .filter(k => !['offset', 'computedOffset', 'easing', 'composite'].includes(k));
        console.log('Animation', a.effect?.target, properties);
    }
})();

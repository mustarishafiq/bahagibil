import { createContext, useContext, useEffect, useRef, useState } from 'react'

export const Shell = createContext(null)
export const useShell = () => useContext(Shell)

// This browser's bills: { token: { key, merchant, at } }. The key is what makes someone the host, or a friend who joined.
export const saved = {
    all: () => { try { return JSON.parse(localStorage.getItem('bahagibil:bills')) ?? {} } catch { return {} } },
    get: (token) => saved.all()[token],
    put: (token, more) => localStorage.setItem('bahagibil:bills', JSON.stringify({ ...saved.all(), [token]: { ...saved.get(token), at: Date.now(), ...more } })),
    drop: (token) => { const { [token]: _, ...rest } = saved.all(); localStorage.setItem('bahagibil:bills', JSON.stringify(rest)) },
}

/** Fails with an Error whose message is a key in words.js. */
export async function call(method, path, body, key) {
    const form = body instanceof FormData
    let response
    try {
        response = await fetch(`/api/${path}`, {
            method,
            headers: { Accept: 'application/json', ...(key && { 'X-Key': key }), ...(body && !form && { 'Content-Type': 'application/json' }) },
            body: form ? body : body && JSON.stringify(body),
        })
    } catch {
        throw new Error('offline')
    }
    if (response.status === 204) return null
    const data = await response.json().catch(() => ({}))
    if (!response.ok) throw new Error(data.error ?? (response.status === 404 ? 'not_found' : response.status === 413 ? 'bad_photo' : 'server'))
    return data
}

export const money = (minor, { currency, decimals }) => new Intl.NumberFormat('en-MY', {
    style: 'currency', currency, currencyDisplay: 'narrowSymbol', minimumFractionDigits: decimals, maximumFractionDigits: decimals,
}).format(minor / 10 ** decimals)

/** What someone typed, as sen. Null if it is not an amount. */
export const toMinor = (text, decimals) => {
    const clean = String(text).trim().replace(',', '.')
    return /^-?\d{1,8}(\.\d*)?$/.test(clean) ? Math.round(Number(clean) * 10 ** decimals) : null
}
export const toText = (minor, decimals) => (minor / 10 ** decimals).toFixed(decimals)

/** Makes a phone photo small enough to send quickly. This also turns an iPhone HEIC into a JPEG. */
export async function shrink(file, longest) {
    try {
        const picture = await createImageBitmap(file, { imageOrientation: 'from-image' })
        const scale = Math.min(1, longest / Math.max(picture.width, picture.height))
        const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(picture.width * scale), height: Math.round(picture.height * scale) })
        const pen = canvas.getContext('2d')
        pen.fillStyle = '#fff'
        pen.fillRect(0, 0, canvas.width, canvas.height)
        pen.drawImage(picture, 0, 0, canvas.width, canvas.height)
        return await new Promise((done) => canvas.toBlob((blob) => done(blob ?? file), 'image/jpeg', 0.88))
    } catch {
        return file
    }
}

/** Counts from the last number to the new one, so a change can be seen. */
export function useCount(target) {
    const [shown, show] = useState(target)
    const from = useRef(target)
    useEffect(() => {
        const start = from.current
        if (start === target) return
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) { from.current = target; show(target); return }
        const began = performance.now()
        let frame
        const step = (now) => {
            const t = Math.min(1, (now - began) / 420)
            from.current = Math.round(start + (target - start) * (1 - (1 - t) ** 3))
            show(from.current)
            if (t < 1) frame = requestAnimationFrame(step)
        }
        frame = requestAnimationFrame(step)
        return () => cancelAnimationFrame(frame)
    }, [target])
    return shown
}

export const ink = (index) => `var(--pen-${index % 8})`

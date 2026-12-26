import { useCallback, useEffect, useRef, useState } from 'react'
import Edit from './Edit'
import Food from './Food'
import { call, saved, useShell } from './lib'
import Split from './Split'

/** Loads one bill, keeps it fresh, and sends changes. */
export default function Bill({ token }) {
    const { t, go, tell } = useShell()
    const [bill, setBill] = useState(null)
    const [problem, setProblem] = useState(null)
    const [editing, setEditing] = useState(false)
    const waiting = useRef(0)
    const version = useRef(0)

    const take = useCallback((next) => {
        version.current = next.version
        setBill(next)
        setProblem(null)
    }, [])

    useEffect(() => {
        let timer, stopped = false
        const load = async () => {
            clearTimeout(timer)
            if (!document.hidden && !waiting.current) {
                try {
                    const next = await call('GET', `bills/${token}?version=${version.current}`, undefined, saved.get(token)?.key)
                    // An answer from before a tap would undo the tap on screen for a moment.
                    if (next && !waiting.current && !stopped) take(next)
                } catch (e) {
                    if (stopped) return
                    if (e.message === 'not_found') { saved.drop(token); setBill(null) }
                    if (e.message === 'not_found' || !version.current) setProblem(e.message)
                    if (e.message === 'not_found') return
                }
            }
            if (!stopped) timer = setTimeout(load, 2000)
        }
        load()
        document.addEventListener('visibilitychange', load)
        return () => { stopped = true; clearTimeout(timer); document.removeEventListener('visibilitychange', load) }
    }, [token, take])

    const merchant = bill?.merchant, known = Boolean(bill?.isHost || bill?.me)
    useEffect(() => {
        if (merchant === undefined) return
        document.title = `${merchant || t('untitled')} | BahagiBil`
        if (known && saved.get(token)?.merchant !== merchant) saved.put(token, { merchant })
    }, [merchant, known, token, t])

    /** Sends a change and shows the bill that comes back. `guess` changes the screen before the answer. */
    const send = useCallback(async (method, path, body, guess) => {
        if (guess) setBill(guess)
        waiting.current++
        let answer
        try {
            answer = await call(method, `bills/${token}${path}`, body, saved.get(token)?.key)
        } catch (e) {
            tell(e.message)
            version.current = 0
        }
        waiting.current--
        if (answer?.key) saved.put(token, { key: answer.key })
        // With quick taps, only the last answer knows about all of them.
        if (answer && !waiting.current) take(answer)
        return answer
    }, [token, tell, take])

    if (problem) {
        return (
            <main className="reading">
                <Food kind="plate" className="empty" />
                <h1>{t(problem)}</h1>
                <button type="button" className="button" onClick={() => go('/')}>{t('startNew')}</button>
            </main>
        )
    }
    if (!bill) return <main className="reading" role="status"><div className="scan"><div className="blank" /></div><h1>{t('loading')}</h1></main>
    if (!bill.open || editing) return <Edit bill={bill} send={send} onDone={() => { setEditing(false); scrollTo(0, 0) }} />
    return <Split bill={bill} send={send} onEdit={() => { setEditing(true); scrollTo(0, 0) }} />
}

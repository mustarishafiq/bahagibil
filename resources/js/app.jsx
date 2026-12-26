import '@fontsource-variable/rethink-sans'
import '@fontsource-variable/sometype-mono'
import '../css/app.css'
import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { createRoot } from 'react-dom/client'
import Bill from './Bill'
import Home from './Home'
import { Shell } from './lib'
import { firstLanguage, say } from './words'

function App() {
    const [path, setPath] = useState(location.pathname)
    const [language, setLanguage] = useState(firstLanguage)
    const [note, setNote] = useState(null)
    const timer = useRef()

    useEffect(() => {
        const back = () => setPath(location.pathname)
        addEventListener('popstate', back)
        return () => removeEventListener('popstate', back)
    }, [])
    useEffect(() => { document.documentElement.lang = language }, [language])

    const go = useCallback((to) => { history.pushState(null, '', to); setPath(to); scrollTo(0, 0) }, [])
    /** Shows a line from words.js at the top for a few seconds. */
    const tell = useCallback((key, bad = true) => {
        setNote({ key, bad })
        clearTimeout(timer.current)
        timer.current = setTimeout(() => setNote(null), bad ? 8000 : 2500)
    }, [])
    const shell = useMemo(() => ({ t: say(language), language, go, tell }), [language, go, tell])
    const choose = (next) => { localStorage.setItem('bahagibil:language', next); setLanguage(next) }
    const token = path.match(/^\/b\/(\w+)$/)?.[1]

    return (
        <Shell value={shell}>
            <header className="top">
                <a href="/" className="logo" aria-label={shell.t('home')} onClick={(e) => { if (!e.metaKey && !e.ctrlKey) { e.preventDefault(); go('/') } }}>
                    <img src="/icon.svg" alt="" width="32" height="32" /> BahagiBil
                </a>
                <div className="languages" role="group" aria-label={shell.t('language')}>
                    <button type="button" lang="en" aria-label="English" aria-pressed={language === 'en'} onClick={() => choose('en')}>EN</button>
                    <button type="button" lang="ms" aria-label="Bahasa Melayu" aria-pressed={language === 'ms'} onClick={() => choose('ms')}>BM</button>
                </div>
            </header>
            <div role="status" className="note-place">{note && <p className={note.bad ? 'note bad' : 'note'}>{shell.t(note.key)}</p>}</div>
            {token ? <Bill key={token} token={token} /> : <Home />}
        </Shell>
    )
}

createRoot(document.getElementById('app')).render(<App />)

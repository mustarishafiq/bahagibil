import { useEffect, useRef } from 'react'
import { useShell } from './lib'

/** A pop-up in the middle on a computer, and a panel that rises from the bottom on a phone or tablet. */
export default function Panel({ title, onClose, children }) {
    const { t } = useShell()
    const ref = useRef()
    useEffect(() => { ref.current.showModal() }, [])
    return (
        <dialog ref={ref} className="panel" aria-labelledby="panel-title" onClose={onClose} onClick={(e) => e.target === ref.current && ref.current.close()}>
            <div className="panel-in">
                <header>
                    <h2 id="panel-title">{title}</h2>
                    <button type="button" className="round" onClick={() => ref.current.close()} aria-label={t('close')}><Cross /></button>
                </header>
                {children}
            </div>
        </dialog>
    )
}

export const Cross = () => <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="m5 5 10 10M15 5 5 15" /></svg>
export const Tick = () => <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="m4 11 4 4 8-10" /></svg>
export const Plus = () => <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M10 4v12M4 10h12" /></svg>
export const Minus = () => <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true"><path d="M4 10h12" /></svg>
export const Camera = () => <svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z" /><circle cx="12" cy="13" r="3.5" /></svg>

export function Confirm({ title, text, action, onYes, onClose }) {
    const { t } = useShell()
    return (
        <Panel title={title} onClose={onClose}>
            <p>{text}</p>
            <div className="actions">
                <button type="button" className="button" onClick={onYes}>{action}</button>
                <button type="button" className="button quiet" onClick={onClose}>{t('cancel')}</button>
            </div>
        </Panel>
    )
}

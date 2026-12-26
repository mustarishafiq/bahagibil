import { useRef, useState } from 'react'
import { money, shrink, toMinor, toText, useCount, useShell } from './lib'
import Food from './Food'
import Panel, { Cross, Plus, Tick } from './Panel'

let nextRow = 1
const row = (line, decimals) => ({ row: nextRow++, id: line?.id ?? null, name: line?.name ?? '', quantity: String(line?.quantity ?? 1), amount: line ? toText(line.amount, decimals) : '' })

export default function Edit({ bill, send, onDone }) {
    const { t, tell, language } = useShell()
    const { decimals } = bill
    const typed = !bill.photo
    const [items, setItems] = useState(() => (bill.items.length ? bill.items : [null]).map((l) => row(l, decimals)))
    const [charges, setCharges] = useState(() => bill.charges.map((l) => row(l, decimals)))
    const [merchant, setMerchant] = useState(bill.merchant)
    const [payer, setPayer] = useState(() => bill.people.find((p) => p.isPayer)?.name ?? localStorage.getItem('bahagibil:name') ?? '')
    const [payNote, setPayNote] = useState(() => bill.payNote || (bill.open ? '' : localStorage.getItem('bahagibil:pay-note') ?? ''))
    const [photoOpen, setPhotoOpen] = useState(false)
    const [saving, setSaving] = useState(false)
    const qrInput = useRef()

    const sum = [...items, ...charges].reduce((all, r) => all + (toMinor(r.amount, decimals) ?? 0), 0)
    const gap = bill.printedTotal === null ? 0 : bill.printedTotal - sum
    const shown = useCount(sum)
    const changer = (set) => (id, more) => set((rows) => rows.map((r) => (r.row === id ? { ...r, ...more } : r)))
    const remover = (set) => (id) => set((rows) => rows.filter((r) => r.row !== id))

    async function save(e) {
        e.preventDefault()
        if ([...items, ...charges].some((r) => toMinor(r.amount, decimals) === null)) return tell('bad_amount')
        setSaving(true)
        const clean = (rows) => rows.map((r) => ({ id: r.id, name: r.name.trim(), quantity: Number(r.quantity), amount: toText(toMinor(r.amount, decimals), decimals) }))
        const answer = await send('PUT', '', { merchant: merchant.trim(), payer: payer.trim(), payNote: payNote.trim(), items: clean(items), charges: clean(charges) })
        setSaving(false)
        if (!answer) return
        localStorage.setItem('bahagibil:name', payer.trim())
        localStorage.setItem('bahagibil:pay-note', payNote.trim())
        onDone()
    }
    async function chooseQr(file) {
        if (!file) return
        const form = new FormData()
        form.append('photo', await shrink(file, 1400), 'qr.jpg')
        send('POST', '/qr', form)
    }

    return (
        <main className={typed ? 'edit' : 'edit with-photo'}>
            {!typed && <aside className="photo-side"><img src={bill.photo} alt={t('photoAlt')} /></aside>}
            <form onSubmit={save}>
                <h1>{t(typed ? 'typeTitle' : 'checkTitle')}</h1>
                <p>{t(typed ? 'typeIntro' : 'checkIntro')}</p>
                {bill.hardToRead && <p className="warn">{t('hardToRead')}</p>}
                {!typed && <button type="button" className="button quiet only-small" onClick={() => setPhotoOpen(true)}>{t('seePhoto')}</button>}

                <div className="lift"><div className="paper form-paper">
                    <label className="field"><span>{t('place')}</span><input value={merchant} maxLength="60" onChange={(e) => setMerchant(e.target.value)} /></label>
                    <h2>{t('items')}</h2>
                    <Rows rows={items} change={changer(setItems)} remove={remover(setItems)} least={1} />
                    <button type="button" className="link" onClick={() => setItems([...items, row(null, decimals)])}><Plus /> {t('addItem')}</button>
                    <h2>{t('charges')}</h2>
                    <p className="small">{t('chargesHelp')}</p>
                    <Rows rows={charges} change={changer(setCharges)} remove={remover(setCharges)} least={0} charge />
                    <button type="button" className="link" onClick={() => setCharges([...charges, row(null, decimals)])}><Plus /> {t('addCharge')}</button>
                    <div className="sum" aria-live="polite">
                        <p className="sum-line"><span>{t('total')}</span><b>{money(shown, bill)}</b></p>
                        {bill.printedTotal !== null && (gap === 0
                            ? <p className="good"><Tick /> {t('matches')}</p>
                            : <div className="warn">
                                <p>{t('differs', { printed: money(bill.printedTotal, bill), sum: money(sum, bill) })}</p>
                                <button type="button" className="link" onClick={() => setCharges([...charges, { ...row(null, decimals), name: t('difference'), amount: toText(gap, decimals) }])}>{t('addDifference', { amount: money(gap, bill) })}</button>
                            </div>)}
                    </div>
                </div></div>

                <section className="pay-setup">
                    <h2>{t('whoPaid')}</h2>
                    <label className="field"><span>{t('yourName')}</span><input value={payer} required maxLength="30" autoComplete="given-name" onChange={(e) => setPayer(e.target.value)} /></label>
                    <h2>{t('payHow')}</h2>
                    <label className="field"><span>{t('optional', { label: t('payNote') })}</span><input value={payNote} maxLength="200" placeholder={t('payNoteHint')} onChange={(e) => setPayNote(e.target.value)} /></label>
                    <div className="field">
                        <span>{t('qrTitle')}</span>
                        <div className="qr-choice">
                            {bill.qr && <img src={bill.qr} alt={t('qrAlt', { name: payer })} />}
                            <input ref={qrInput} type="file" accept="image/*" hidden onChange={(e) => { chooseQr(e.target.files[0]); e.target.value = '' }} />
                            <div>
                                <button type="button" className="button quiet" onClick={() => qrInput.current.click()}>{t(bill.qr ? 'qrChange' : 'qrAdd')}</button>
                                {bill.qr && <button type="button" className="link" onClick={() => send('DELETE', '/qr')}>{t('qrRemove')}</button>}
                            </div>
                        </div>
                    </div>
                </section>

                <p className="small">{t('whoSees', { date: new Date(bill.expires).toLocaleDateString(language === 'ms' ? 'ms-MY' : 'en-MY', { day: 'numeric', month: 'long', year: 'numeric' }) })}</p>
                <div className="actions">
                    <button className="button big" disabled={saving}>{t(bill.open ? 'saveBill' : 'openBill')}</button>
                    {bill.open && <button type="button" className="button quiet" onClick={onDone}>{t('cancel')}</button>}
                </div>
            </form>
            {photoOpen && <Panel title={t('photoAlt')} onClose={() => setPhotoOpen(false)}><img className="photo-full" src={bill.photo} alt={t('photoAlt')} /></Panel>}
        </main>
    )
}

function Rows({ rows, change, remove, least, charge = false }) {
    const { t } = useShell()
    return (
        <ul className={charge ? 'rows charge-rows' : 'rows'}>
            {rows.map((r) => (
                <li key={r.row}>
                    {!charge && <Food name={r.name} />}
                    {!charge && <input className="in-quantity" aria-label={t('quantity')} type="number" min="1" max="99" required value={r.quantity} onChange={(e) => change(r.row, { quantity: e.target.value })} />}
                    <input className="in-name" aria-label={t(charge ? 'chargeName' : 'itemName')} placeholder={t(charge ? 'chargeName' : 'itemName')} maxLength="80" required value={r.name} onChange={(e) => change(r.row, { name: e.target.value })} />
                    <input className="in-amount" aria-label={t(charge ? 'amount' : 'lineTotal')} placeholder="0.00" inputMode={charge ? 'text' : 'decimal'} required value={r.amount} onChange={(e) => change(r.row, { amount: e.target.value })} />
                    <button type="button" className="round" disabled={rows.length <= least} onClick={() => remove(r.row)} aria-label={t('remove', { name: r.name || '?' })}><Cross /></button>
                </li>
            ))}
        </ul>
    )
}

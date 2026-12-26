import { QRCodeSVG } from 'qrcode.react'
import { useState } from 'react'
import Food from './Food'
import { ink, money, saved, useCount, useShell } from './lib'
import Panel, { Confirm, Cross, Minus, Plus, Tick } from './Panel'

export default function Split({ bill, send, onEdit }) {
    const { t, go, tell } = useShell()
    const { people, items, isHost } = bill
    const [chosen, setChosen] = useState(null)
    // The link is the next thing the host needs, so it opens by itself once.
    const [open, setOpen] = useState(() => (isHost && people.length === 1 && !saved.get(bill.token)?.shared ? 'share' : null))
    const payer = people.find((p) => p.isPayer)
    const active = people.find((p) => p.id === (isHost && chosen) || (p.id === bill.me && !(isHost && people.some((q) => q.id === chosen))))
    const pen = Object.fromEntries(people.map((p, i) => [p.id, ink(i)]))
    const place = bill.merchant || t('untitled')
    const close = () => { if (open === 'share') saved.put(bill.token, { shared: true }); setOpen(null) }

    function pick(item, portions) {
        if (active.paid !== null) return tell(isHost ? 'already_paid' : 'paidLocked')
        send('PUT', `/people/${active.id}/picks/${item.id}`, { portions }, (now) => {
            const { [active.id]: _, ...others } = now.picks[item.id] ?? {}
            return { ...now, picks: { ...now.picks, [item.id]: portions ? { ...others, [active.id]: portions } : others } }
        })
    }
    const setPaid = (person, paid) => send('PUT', `/people/${person.id}/paid`, { paid })
    const owing = people.filter((p) => !p.isPayer && p.share > 0 && p.paid === null)
    const debtors = people.filter((p) => !p.isPayer && p.share > 0)
    const finished = bill.unpicked === 0 && debtors.length > 0 && debtors.every((p) => p.paid === p.share)
    const remind = [t('remindText', { place, payer: payer.name }), ...owing.map((p) => `${p.name}: ${money(p.share, bill)}`), `${location.origin}/b/${bill.token}`].join('\n')

    return (
        <main className="split">
            <div className="split-head">
                <h1>{place}</h1>
                <p>{t('paidFor', { name: payer.name, total: money(bill.total, bill) })}</p>
            </div>

            <div className="receipt-side">
                {active ? (
                    <>
                        {isHost && (
                            <div className="picking" role="group" aria-label={t('pickingFor')}>
                                <span>{t('pickingFor')}</span>
                                {people.map((p) => <button key={p.id} type="button" className="chip" style={{ '--pen': pen[p.id] }} aria-pressed={p.id === active.id} onClick={() => setChosen(p.id)}>{p.name}</button>)}
                                <button type="button" className="chip add" onClick={() => setOpen('add')}><Plus /> {t('addPerson')}</button>
                            </div>
                        )}
                        <p className="hint">{active.paid !== null && !isHost ? t('paidLocked') : active.id === bill.me ? t('tapYours') : t('tapTheirs', active)}</p>
                    </>
                ) : <Join send={send} />}

                <div className="lift"><div className="paper receipt">
                    <ul>
                        {items.map((item) => <Item key={item.id} item={item} bill={bill} active={active} pen={pen} pick={pick} />)}
                    </ul>
                    <dl>
                        {bill.charges.map((c) => <div key={c.id}><dt>{c.name}</dt><dd>{money(c.amount, bill)}</dd></div>)}
                        <div className="grand"><dt>{t('total')}</dt><dd>{money(bill.total, bill)}</dd></div>
                    </dl>
                </div></div>
            </div>

            <section className="stubs" aria-label={t('sharesTitle')}>
                <h2>{t('sharesTitle')}</h2>
                <Ring bill={bill} pen={pen} finished={finished} />
                <p className={finished ? 'state done' : 'state'} aria-live="polite">
                    {finished ? <><Tick /> {t('allPaid')}</> : bill.unpicked === 0 ? <><Tick /> {t('allPicked')}</> : <><span>{t('unpicked')}</span> <b>{money(bill.unpicked, bill)}</b></>}
                </p>
                <ul>
                    {people.map((p) => (
                        <li key={p.id} className={p.paid !== null ? 'stub is-paid' : 'stub'} style={{ '--pen': pen[p.id] }}>
                            <span className="face" aria-hidden="true">{p.name.slice(0, 1).toUpperCase()}</span>
                            <span className="who">{p.id === bill.me ? t('you', { name: p.name }) : p.name}</span>
                            <Amount value={p.share} bill={bill} />
                            <span className="stub-state">
                                {p.isPayer ? t('payer') : p.paid === null ? '' : p.paid === p.share ? <><Tick /> {t('paid')}</> : t('paidDiffers', { paid: money(p.paid, bill), share: money(p.share, bill) })}
                            </span>
                            {isHost && !p.isPayer && (
                                <span className="stub-actions">
                                    {(p.share > 0 || p.paid !== null) && <button type="button" className="link" onClick={() => setPaid(p, p.paid === null)}>{t(p.paid === null ? 'markPaid' : 'markUnpaid')}</button>}
                                    <button type="button" className="round" onClick={() => setOpen({ remove: p })} aria-label={t('remove', { name: p.name })}><Cross /></button>
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
                {isHost && (
                    <div className="host-tools">
                        {owing.length > 0 && <a className="link" href={`https://wa.me/?text=${encodeURIComponent(remind)}`} target="_blank" rel="noreferrer">{t('remind')}</a>}
                        <button type="button" className="link" onClick={onEdit}>{t('edit')}</button>
                        <button type="button" className="link" onClick={() => setOpen('delete')}>{t('deleteBill')}</button>
                    </div>
                )}
                {bill.photo && <button type="button" className="link" onClick={() => setOpen('photo')}>{t('seePhoto')}</button>}
            </section>

            {active && (
                <div className="bar" style={{ '--pen': pen[active.id] }}>
                    <button type="button" className="bar-share" onClick={() => setOpen('details')}>
                        <span>{active.id === bill.me ? t('yourShare') : t('shareOf', { name: active.name })}</span>
                        <Amount value={active.share} bill={bill} />
                    </button>
                    {isHost
                        ? <button type="button" className="button" onClick={() => setOpen('share')}>{t('share')}</button>
                        : <button type="button" className="button" onClick={() => setOpen('details')}>{active.paid !== null ? <><Tick /> {t('paid')}</> : t('seePay', { name: payer.name })}</button>}
                </div>
            )}

            {open === 'share' && <Share bill={bill} place={place} onClose={close} />}
            {open === 'details' && active && <Details bill={bill} person={active} payer={payer} setPaid={setPaid} onClose={close} />}
            {open === 'photo' && <Panel title={t('photoAlt')} onClose={close}><img className="photo-full" src={bill.photo} alt={t('photoAlt')} /></Panel>}
            {open === 'add' && (
                <Panel title={t('addPersonTitle')} onClose={close}>
                    <NameForm label={t('personName')} action={t('addPerson')} onName={async (name) => { const answer = await send('POST', '/people', { name }); if (answer) { setChosen(answer.added); setOpen(null) } }} />
                </Panel>
            )}
            {open?.remove && <Confirm title={t('removePersonTitle', open.remove)} text={t('removePersonText', open.remove)} action={t('removeIt')} onClose={close} onYes={() => { send('DELETE', `/people/${open.remove.id}`); setOpen(null) }} />}
            {open === 'delete' && <Confirm title={t('deleteTitle')} text={t('deleteText')} action={t('deleteIt')} onClose={close} onYes={async () => { if (await send('DELETE', '') === null) { saved.drop(bill.token); go('/') } }} />}
        </main>
    )
}

function Amount({ value, bill }) {
    return <b className="amount">{money(useCount(value), bill)}</b>
}

/** The bill as a plate. Each person colours in their share, and grey is what nobody has picked. */
function Ring({ bill, pen, finished }) {
    const { t } = useShell()
    const picked = bill.total > 0 ? Math.round((1 - bill.unpicked / bill.total) * 100) : 0
    let from = 0
    return (
        <div className={finished ? 'ring finished' : 'ring'} aria-hidden="true">
            <svg viewBox="0 0 120 120">
                <circle cx="60" cy="60" r="49" className="ring-base" />
                {bill.people.map((p) => {
                    const part = bill.total > 0 ? Math.max(0, p.share / bill.total * 100) : 0
                    const start = from
                    from += part
                    return <circle key={p.id} cx="60" cy="60" r="49" pathLength="100" className="ring-part" style={{ stroke: pen[p.id], strokeDasharray: `${part} ${100 - part}`, strokeDashoffset: -start }} />
                })}
            </svg>
            <div className="ring-in">{finished ? <Tick /> : <b>{picked}%</b>}<span>{t(finished ? 'paid' : 'pickedShort')}</span></div>
            {finished && bill.people.flatMap((p, i) => [0, 1, 2, 3].map((k) => <i key={`${p.id}-${k}`} className="scrap" style={{ background: pen[p.id], '--turn': `${(i * 4 + k) * 360 / (bill.people.length * 4)}deg` }} />))}
        </div>
    )
}

function Item({ item, bill, active, pen, pick }) {
    const { t } = useShell()
    const picks = bill.picks[item.id] ?? {}
    const pickers = bill.people.filter((p) => picks[p.id])
    const taken = pickers.reduce((sum, p) => sum + picks[p.id], 0)
    const mine = active ? picks[active.id] ?? 0 : 0
    const left = item.quantity - taken
    const inside = (
        <>
            <span className="mark" aria-hidden="true">
                {pickers.map((p) => <i key={p.id} style={{ background: pen[p.id], flexGrow: picks[p.id] }} />)}
                {left > 0 && taken > 0 && <i className="gap" style={{ flexGrow: left }} />}
            </span>
            <Food key={mine ? 'mine' : 'not'} name={item.name} className={mine ? 'hop' : ''} />
            <span className="item-name">{item.quantity > 1 && <b>{item.quantity} x </b>}{item.name}</span>
            <span className="item-amount">{money(item.amount, bill)}</span>
            <span className="item-who">
                {pickers.length === 0 ? t('nobodyYet') : pickers.map((p) => (picks[p.id] > 1 ? `${p.name} x${picks[p.id]}` : p.name)).join(', ')}
                {pickers.length > 0 && left > 0 && `. ${t('leftOver', { n: left })}`}
            </span>
        </>
    )
    return (
        <li>
            {active ? <button type="button" className="item" aria-pressed={mine > 0} onClick={() => pick(item, mine ? 0 : 1)}>{inside}</button> : <div className="item">{inside}</div>}
            {mine > 0 && item.quantity > 1 && (
                <div className="stepper">
                    <button type="button" className="round" onClick={() => pick(item, mine - 1)} aria-label={t('less', item)}><Minus /></button>
                    <span>{t('portions', { n: mine, all: item.quantity })}</span>
                    <button type="button" className="round" disabled={mine >= item.quantity} onClick={() => pick(item, mine + 1)} aria-label={t('more', item)}><Plus /></button>
                </div>
            )}
        </li>
    )
}

function Join({ send }) {
    const { t } = useShell()
    return (
        <div className="join">
            <h2>{t('joinTitle')}</h2>
            <NameForm label={t('joinName')} action={t('join')} first={localStorage.getItem('bahagibil:name') ?? ''} onName={async (name) => { if (await send('POST', '/people', { name })) localStorage.setItem('bahagibil:name', name) }} />
        </div>
    )
}

function NameForm({ label, action, first = '', onName }) {
    const [name, setName] = useState(first)
    const [busy, setBusy] = useState(false)
    return (
        <form className="name-form" onSubmit={async (e) => { e.preventDefault(); if (!name.trim()) return; setBusy(true); await onName(name.trim()); setBusy(false) }}>
            <label className="field"><span>{label}</span><input value={name} required maxLength="30" onChange={(e) => setName(e.target.value)} /></label>
            <button className="button" disabled={busy}>{action}</button>
        </form>
    )
}

function Share({ bill, place, onClose }) {
    const { t } = useShell()
    const link = `${location.origin}/b/${bill.token}`
    const [copied, copy] = useCopy()
    return (
        <Panel title={t('shareTitle')} onClose={onClose}>
            <div className="actions">
                <a className="button big" href={`https://wa.me/?text=${encodeURIComponent(t('message', { place, total: money(bill.total, bill), link }))}`} target="_blank" rel="noreferrer">{t('whatsapp')}</a>
                <button type="button" className="button quiet" onClick={() => copy(link)}>{copied ? <><Tick /> {t('copied')}</> : t('copy')}</button>
            </div>
            <div className="link-qr"><QRCodeSVG value={link} size={176} title={t('linkQrAlt')} fgColor="#10261d" /><p>{t('scanHere')}</p></div>
        </Panel>
    )
}

function Details({ bill, person, payer, setPaid, onClose }) {
    const { t } = useShell()
    const [copied, copy] = useCopy()
    const pays = !person.isPayer
    const lines = [...bill.items, ...bill.charges].filter((l) => person.lines[l.id])
    return (
        <Panel title={pays ? t('payTitle', { name: payer.name, amount: money(person.share, bill) }) : t('shareOf', person)} onClose={onClose}>
            {lines.length === 0 ? <p>{t('nothingPicked')}</p> : (
                <dl className="breakdown">
                    {lines.map((l) => <div key={l.id}><dt>{l.name}</dt><dd>{money(person.lines[l.id], bill)}</dd></div>)}
                    <div className="grand"><dt>{t('total')}</dt><dd>{money(person.share, bill)}</dd></div>
                </dl>
            )}
            {pays && lines.length > 0 && (
                <>
                    {bill.unpicked > 0 && person.paid === null && <p className="small">{t('stillUnpicked')}</p>}
                    {person.paid === null && (bill.payNote || bill.qr ? (
                        <div className="pay-info">
                            {bill.payNote && <p className="pay-note"><span>{bill.payNote}</span><button type="button" className="link" onClick={() => copy(bill.payNote)}>{copied ? <Tick /> : null} {t('copyNote')}</button></p>}
                            {bill.qr && <figure><img src={bill.qr} alt={t('qrAlt', payer)} /><figcaption>{t('qrHow')} <a className="link" href={bill.qr} download="duitnow-qr.jpg">{t('saveQr')}</a></figcaption></figure>}
                        </div>
                    ) : <p>{t('noPayInfo', payer)}</p>)}
                    <div className="actions">
                        <button type="button" className={person.paid === null ? 'button big' : 'button quiet'} onClick={() => { setPaid(person, person.paid === null); onClose() }}>{t(person.paid === null ? 'iPaid' : 'undoPaid')}</button>
                    </div>
                </>
            )}
        </Panel>
    )
}

function useCopy() {
    const [done, setDone] = useState(false)
    return [done, async (text) => { try { await navigator.clipboard.writeText(text) } catch { prompt('', text) } setDone(true); setTimeout(() => setDone(false), 2000) }]
}

import { useEffect, useRef, useState } from 'react'
import { call, saved, shrink, useShell } from './lib'
import { Camera } from './Panel'
import Food from './Food'

export default function Home() {
    const { t, go, tell, language } = useShell()
    const [busy, setBusy] = useState(null)
    const input = useRef()
    const bills = Object.entries(saved.all()).sort((a, b) => b[1].at - a[1].at).slice(0, 5)
    useEffect(() => { document.title = 'BahagiBil' }, [])

    async function start(body, preview) {
        setBusy({ preview })
        try {
            const { token, key, problem } = await call('POST', 'bills', body)
            saved.put(token, { key, merchant: '' })
            go(`/b/${token}`)
            if (problem) tell(problem)
        } catch (e) {
            setBusy(null)
            tell(e.message)
        } finally {
            if (preview) URL.revokeObjectURL(preview)
        }
    }
    async function photo(file) {
        if (!file) return
        setBusy({})
        const small = await shrink(file, 2000)
        const form = new FormData()
        form.append('photo', small, 'receipt.jpg')
        start(form, URL.createObjectURL(small))
    }

    if (busy) {
        return (
            <main className="reading" role="status">
                <div className="scan">{busy.preview ? <img src={busy.preview} alt="" /> : <div className="blank" />}</div>
                <div className="served" aria-hidden="true">{['rice', 'icedTea', 'satay', 'soup', 'roti'].map((kind) => <Food key={kind} kind={kind} />)}</div>
                <h1>{t(busy.preview ? 'reading' : 'loading')}</h1>
                {busy.preview && <p>{t('readingWait')}</p>}
            </main>
        )
    }
    return (
        <main className="home">
            <div className="pitch">
                <h1>{t('headline')}</h1>
                <p className="intro">{t('intro')}</p>
                <input ref={input} type="file" accept="image/*" hidden onChange={(e) => { photo(e.target.files[0]); e.target.value = '' }} />
                <button type="button" className="button big" onClick={() => input.current.click()}><Camera /> {t('snap')}</button>
                <div className="other-ways">
                    <button type="button" className="link" onClick={() => start({ sample: true })}>{t('sample')}</button>
                    <button type="button" className="link" onClick={() => start({})}>{t('typeIt')}</button>
                </div>
                <p className="small">{t('noAccount')}</p>
                {bills.length > 0 && (
                    <section className="recent">
                        <h2>{t('yourBills')}</h2>
                        <ul>{bills.map(([token, bill]) => (
                            <li key={token}><a href={`/b/${token}`} onClick={(e) => { if (!e.metaKey && !e.ctrlKey) { e.preventDefault(); go(`/b/${token}`) } }}>
                                <span>{bill.merchant || t('untitled')}</span>
                                <time>{new Date(bill.at).toLocaleDateString(language === 'ms' ? 'ms-MY' : 'en-MY', { day: 'numeric', month: 'short' })}</time>
                            </a></li>
                        ))}</ul>
                    </section>
                )}
            </div>
            <Demo />
        </main>
    )
}

/** The whole idea in one picture: friends at a table mark one receipt, and each dish finds its owner. */
function Demo() {
    const rows = [
        ['Nasi goreng', '12.90', ['Mei']],
        ['Teh ais', '3.50', ['Ali']],
        ['Ikan bakar', '38.00', ['Ali', 'Mei', 'Ravi']],
        ['Satay ayam', '24.00', ['Ravi', 'Ali']],
        ['Cendol', '8.50', ['Ravi']],
    ]
    const pens = { Ali: 0, Mei: 1, Ravi: 2 }
    return (
        <div className="demo" aria-hidden="true">
            <div className="table">
                {rows.map(([name, , who], i) => (
                    <span key={name} className={`dish dish-${i}`} style={{ '--at': `${0.5 + i * 0.4}s`, '--ring': `conic-gradient(${who.map((p, k) => `var(--pen-${pens[p]}) ${k / who.length}turn ${(k + 1) / who.length}turn`).join(', ')})` }}><Food name={name} /></span>
                ))}
                <div className="lift"><div className="paper">
                    <p className="shop">Restoran Selera Bayu</p>
                    {rows.map(([name, amount, who], i) => (
                        <div className="demo-row" key={name}>
                            <span className="mark">{who.map((p, k) => <i key={p} style={{ background: `var(--pen-${pens[p]})`, animationDelay: `${0.5 + i * 0.4 + k * 0.12}s` }} />)}</span>
                            <span>{name}</span><span>{amount}</span>
                        </div>
                    ))}
                </div></div>
            </div>
            <ul className="demo-people">{[['Mei', '25.57'], ['Ali', '28.17'], ['Ravi', '33.16']].map(([name, amount], i) => (
                <li key={name} style={{ '--pen': `var(--pen-${pens[name]})`, animationDelay: `${2.7 + i * 0.12}s` }}><span>{name}</span><b>RM {amount}</b></li>
            ))}</ul>
        </div>
    )
}

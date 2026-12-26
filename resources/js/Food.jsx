// Small drawings of what people order. Each is picked by words on the receipt, in English or Malay.
const plate = <><ellipse cx="24" cy="29" rx="22" ry="13" fill="#c9d6d0" /><ellipse cx="24" cy="27" rx="22" ry="13" fill="#fff" /><ellipse cx="24" cy="27" rx="16" ry="8.5" fill="#e9efec" /></>
const bowl = (soup) => <><path d="M4 23h40c0 11-8 19-20 19S4 34 4 23z" fill="#2f6fd0" /><path d="M7 31c2 7 9 11 17 11s15-4 17-11z" fill="#2459ab" /><ellipse cx="24" cy="23" rx="20" ry="7" fill="#fff" /><ellipse cx="24" cy="23" rx="17" ry="5.2" fill={soup} /></>
const glass = (drink) => <><path d="M12 9h24l-3 33a3 3 0 0 1-3 2.600H18a3 3 0 0 1-3-2.600z" fill="#dcebf2" /><path d="M13.2 17h21.600l-2.3 24a2 2 0 0 1-2 1.800h-13a2 2 0 0 1-2-1.800z" fill={drink} /><path d="m29 14 5-12" stroke="#e4442b" strokeWidth="2.6" strokeLinecap="round" /><rect x="16" y="15" width="7" height="7" rx="1.5" fill="#fff" opacity=".75" transform="rotate(-12 19 18)" /><rect x="24" y="17" width="7" height="7" rx="1.5" fill="#fff" opacity=".6" transform="rotate(14 27 20)" /></>
const stick = (x, y) => <g key={x} transform={`rotate(-28 ${x} ${y})`}><path d={`M${x - 19} ${y}h38`} stroke="#d9b070" strokeWidth="1.8" /><rect x={x - 11} y={y - 3} width="7" height="6" rx="2.5" fill="#a4501d" /><rect x={x - 3} y={y - 3} width="7" height="6" rx="2.5" fill="#bf6526" /><rect x={x + 5} y={y - 3} width="7" height="6" rx="2.5" fill="#a4501d" /></g>

const drawings = {
    rice: <>{plate}<path d="M11 27c0-9 6-15 13-15s13 6 13 15c-6 4-20 4-26 0z" fill="#f2a83b" /><g fill="#d9801c"><circle cx="19" cy="21" r="1.5" /><circle cx="28" cy="18" r="1.5" /><circle cx="25" cy="25" r="1.5" /></g><circle cx="32" cy="25" r="5" fill="#fff" /><circle cx="32" cy="25" r="2.4" fill="#ffc928" /><path d="M10 28c3-3 6-3 8 0z" fill="#3f9d4f" /></>,
    noodles: <>{plate}<path d="M10 27c0-7 6-12 14-12s14 5 14 12c-6 5-22 5-28 0z" fill="#e58a2b" /><g fill="none" stroke="#f9c15c" strokeWidth="2" strokeLinecap="round"><path d="M13 26c4-8 10-8 13-2s7 4 9 0" /><path d="M15 21c5-4 9-3 12 1s5 3 7 1" /><path d="M14 29c6 2 14 2 20 0" /></g><circle cx="21" cy="19" r="2.2" fill="#e4442b" /><path d="M28 17c3-2 5 0 5 2z" fill="#3f9d4f" /></>,
    fish: <>{plate}<path d="M8 26c6-9 18-10 26-2l7-5c-1 5-1 8 0 13l-7-5c-8 7-20 7-26-1z" fill="#c4622a" /><path d="M18 20c2 4 2 8 0 12M24 19c2 4 2 10 0 13" stroke="#8f3f15" strokeWidth="2" fill="none" /><circle cx="13" cy="25" r="1.6" fill="#fff" /><path d="M30 32a6 6 0 0 0 10-3z" fill="#b9e04e" /></>,
    satay: <>{plate}{stick(20, 22)}{stick(26, 27)}{stick(31, 32)}</>,
    icedTea: glass('#d98a45'),
    pinkDrink: glass('#f58fa8'),
    iced: glass('#f5b32e'),
    hot: <><path d="M36 22h4a6 6 0 0 1 0 12h-5" fill="none" stroke="#cfdad5" strokeWidth="3.5" /><path d="M8 17h29v15a10 10 0 0 1-10 10h-9A10 10 0 0 1 8 32z" fill="#fff" /><path d="M8 24h29v5H8z" fill="#0b6b47" /><ellipse cx="22.5" cy="17" rx="14.5" ry="4" fill="#e4ebe8" /><ellipse cx="22.5" cy="17" rx="12" ry="2.8" fill="#7a4524" /><path className="steam" d="M17 11c-3-3 3-4 0-8M26 11c-3-3 3-4 0-8" fill="none" stroke="#9fb1aa" strokeWidth="2" strokeLinecap="round" /></>,
    cendol: <>{bowl('#f4ead9')}<path d="M10 23c2-10 8-15 14-15s12 5 14 15c-8 4-20 4-28 0z" fill="#eef6fa" /><g fill="none" stroke="#3fa34d" strokeWidth="2.6" strokeLinecap="round"><path d="M14 21c2-3 4-3 6 0M22 23c2-4 5-4 7 0M29 19c2-2 4-1 5 1" /></g><path d="M19 9c3 4 1 6 5 8s4 0 6 3l-2-7-4-5z" fill="#8a4b20" /></>,
    roti: <>{plate}<path d="m10 25 13-9 15 7-13 10z" fill="#e9b45c" /><path d="m10 22 13-9 15 7-13 10z" fill="#f7d088" /><g fill="#c98531"><ellipse cx="20" cy="20" rx="2.5" ry="1.3" /><ellipse cx="28" cy="22" rx="3" ry="1.4" /><ellipse cx="25" cy="17" rx="1.8" ry="1" /></g><circle cx="37" cy="31" r="6" fill="#fff" /><circle cx="37" cy="31" r="4.5" fill="#e28a1d" /></>,
    chicken: <>{plate}<path d="M12 26c-2-8 6-14 13-12 6 1 9 6 7 11-3 7-17 9-20 1z" fill="#c4622a" /><path d="M17 20c2-4 6-5 9-4" stroke="#eb9a55" strokeWidth="2.4" fill="none" strokeLinecap="round" /><path d="m31 26 7 5" stroke="#fff" strokeWidth="4" strokeLinecap="round" /><circle cx="39" cy="30" r="2.6" fill="#fff" /><circle cx="37.5" cy="33" r="2.6" fill="#fff" /></>,
    soup: <>{bowl('#e8742c')}<circle cx="17" cy="23" r="2.8" fill="#fff" /><path d="M25 24c1-4 6-4 7 0" stroke="#f9c15c" strokeWidth="2.4" fill="none" /><path d="M21 21c2-2 4-1 4 1z" fill="#3f9d4f" /><path className="steam" d="M18 14c-3-3 3-5 0-9M29 14c-3-3 3-5 0-9" fill="none" stroke="#9fb1aa" strokeWidth="2" strokeLinecap="round" /></>,
    greens: <>{plate}<path d="M11 28c-1-8 6-13 11-11 3-5 12-3 12 3 5 1 4 7 0 9-7 3-18 3-23-1z" fill="#3f9d4f" /><path d="M16 26c3-4 6-5 9-5M24 28c2-4 5-5 8-5" stroke="#8fd06c" strokeWidth="2.2" fill="none" strokeLinecap="round" /><circle cx="22" cy="20" r="1.8" fill="#e4442b" /></>,
    burger: <><path d="M7 22C7 12 15 7 24 7s17 5 17 15z" fill="#e9a23f" /><g fill="#fff3d6"><circle cx="18" cy="14" r="1.2" /><circle cx="25" cy="12" r="1.2" /><circle cx="31" cy="16" r="1.2" /></g><path d="M5 24c4-3 6 3 10 0s6 3 10 0 6 3 10 0 5 1 8 0v4H5z" fill="#5fb04b" /><rect x="6" y="28" width="36" height="6" rx="3" fill="#7a3c1c" /><path d="M7 35h34v2a5 5 0 0 1-5 5H12a5 5 0 0 1-5-5z" fill="#e9a23f" /></>,
    plate: <>{plate}<path d="M17 19v15M14 19v4a3 3 0 0 0 6 0v-4M31 34V19c4 1 4 8 0 9" fill="none" stroke="#0b6b47" strokeWidth="2.2" strokeLinecap="round" /></>,
}

// The first match wins, so "nasi goreng ayam" is rice and "sup ayam" is soup.
const words = [
    ['pinkDrink', /bandung|sirap|rose syrup/], ['cendol', /cendol|\babc\b|ais kacang|ice cream|aiskrim|dessert|kek|cake|pudding/],
    ['icedTea', /(teh|tea|kopi|coffee|milo|latte|nescafe|neslo).*(ais|ice)|(ais|iced?) .*(tea|coffee|latte|milo)|teh o ais/],
    ['hot', /\b(teh|tea|kopi|coffee|milo|latte|cappuccino|americano|espresso|nescafe|horlicks)\b/],
    ['iced', /\b(jus|juice|limau|lemon|air|water|cola|coke|sprite|100plus|soda|ais|smoothie|drink|bir|beer)\b/],
    ['satay', /sate|satay|cucuk|skewer|lok ?lok/], ['soup', /sup|soup|laksa|soto|tom ?yam|kari mee|curry mee|ramen|\bpho\b|bakso|steamboat/],
    ['rice', /nasi|rice|biryani|briyani|donburi|bubur/], ['noodles', /\b(mee|mi|mihun|bihun|kuey|kway|koay|noodles?|spag\w*|pasta|udon|maggi|wantan)\b/],
    ['roti', /roti|canai|naan|tosai|thosai|chapati|capati|prata|murtabak|toast|bread|pancake/], ['burger', /burger|sandwich|sub\b/],
    ['fish', /ikan|fish|siakap|pari|udang|prawn|sotong|squid|ketam|crab|salmon|kerang/], ['chicken', /ayam|chicken|daging|beef|kambing|lamb|itik|duck|steak|wing|chop/],
    ['greens', /sayur|kangkung|kailan|salad|taugeh|vege|broccoli|ulam/],
]
export const foodFor = (name) => words.find(([, pattern]) => pattern.test(name.toLowerCase()))?.[0] ?? 'plate'

export default function Food({ name, kind = foodFor(name), className = '' }) {
    return <svg className={`food ${className}`} viewBox="0 0 48 48" aria-hidden="true">{drawings[kind]}</svg>
}

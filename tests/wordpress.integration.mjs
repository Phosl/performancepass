// Real local WordPress + Next.js integration, with isolated disposable fixtures.
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { randomBytes, createHash } from 'node:crypto';
const origin = 'http://localhost:3017';
const wp = '/Users/filippodegennaro/siti/performancepassadmin';
const php = '/Applications/MAMP/bin/php/php8.2.0/bin/php';
const env = Object.fromEntries(readFileSync('.env.local','utf8').trim().split('\n').map(l=>[l.slice(0,l.indexOf('=')), l.slice(l.indexOf('=')+1)]));
assert.equal(env.APP_ORIGIN, origin);
const run = 'pp-test-' + Date.now().toString(36);
function fixture(action,email='') { return JSON.parse(execFileSync(php,['wordpress/tools/test-fixtures.php',wp,run,action,...(email?[email]:[])],{encoding:'utf8'})); }
let count=0;
function check(label) { count++; console.log('PASS',label); }
class Browser {
  cookies = new Map();
  async request(path,method='GET',body,custom={}) {
    const response=await fetch(origin+'/api/pass/'+path,{method,headers:{'Content-Type':'application/json',Origin:origin,Cookie:[...this.cookies].map(([k,v])=>k+'='+v).join('; '),...custom},body:body===undefined?undefined:JSON.stringify(body)});
    const setCookies=response.headers.getSetCookie();
    for (const raw of setCookies) { const [pair]=raw.split(';');const i=pair.indexOf('=');this.cookies.set(pair.slice(0,i),pair.slice(i+1)); }
    return { status:response.status, data:await response.json(), headers:response.headers, setCookies };
  }
}
async function requestLink(browser,email,purpose='register') {
 const r=await browser.request('auth/request','POST',{purpose,email,name:'Atleta di prova'});assert.equal(r.status,200,JSON.stringify(r.data));assert.equal(r.data.delivery,'local');
 const message=fixture('email',email);assert.match(message.token,/^[a-f0-9]{64}$/);return message.token;
}
const a=new Browser(), b=new Browser(), anonymous=new Browser();
let fixtures;
try {
 fixtures=fixture('setup');
 const key=env.WORDPRESS_BRIDGE_KEY;
 let r=await fetch(env.WORDPRESS_API_URL+'/catalog');assert.equal(r.status,403);
 r=await fetch(env.WORDPRESS_API_URL+'/catalog',{headers:{'X-PP-Bridge':'forged'}});assert.equal(r.status,403);check('API WordPress senza chiave o con chiave falsa: negata');
 r=await fetch(env.WORDPRESS_API_URL+'/catalog',{headers:{'X-PP-Bridge':key}});const catalog=await r.json();
 const serialized=JSON.stringify(catalog);assert(!serialized.includes('PRIVATE_TEXT_'));assert(!serialized.includes('SECRET_CODE_'));assert(!serialized.includes('/redeem'));check('Catalogo privo di testi riservati, codici e link di riscatto');
 r=await fetch('http://localhost/performancepassadmin/wp-json/wp/v2/pp_video');assert.equal(r.status,404);check('Nessuna esposizione dei CPT nelle API generiche');
 assert.equal((await anonymous.request('me')).status,401);
 assert.equal((await anonymous.request('content/'+run+'-private')).status,403);
 assert.equal((await anonymous.request('benefits/'+fixtures.benefit+'/redeem')).status,401);
 assert.equal((await anonymous.request('content/'+run+'-public')).data.text,'PUBLIC_TEXT_'+run);check('Anteprima pubblica e contenuti protetti verificati da anonimo');
 assert.equal((await a.request('auth/request','POST',{email:run+'-a@example.test',purpose:'register',name:'A'}, {Origin:'https://evil.example'})).status,403);check('Richiesta da origine estranea respinta');
 const emailA=run+'-a@example.test', emailB=run+'-b@example.test';
 const tokenA=await requestLink(a,emailA);
 assert.equal(fixture('user',emailA).exists,false);check('Nessun utente creato prima della conferma email');
 assert.equal((await b.request('auth/verify','POST',{token:tokenA})).status,400);
 b.cookies.set('pp_challenge','wrong-browser');assert.equal((await b.request('auth/verify','POST',{token:tokenA})).status,400);check('Link aperto senza browser corretto respinto');
 const verified=await a.request('auth/verify','POST',{token:tokenA});assert.equal(verified.status,200,JSON.stringify(verified.data));assert.equal(verified.data.profile.status,'member');assert.equal(verified.data.profile.email,emailA);assert(!('session' in verified.data));
 assert(verified.setCookies.some(c=>c.startsWith('pp_session=')&&c.includes('HttpOnly')&&c.toLowerCase().includes('samesite=lax')));
 assert.deepEqual(fixture('user',emailA).role,['pp_member']);check('Verifica crea membro WordPress e sessione HttpOnly senza token nel JSON');
 assert.equal((await a.request('auth/verify','POST',{token:tokenA})).status,400);check('Link di conferma non riutilizzabile');
 assert.equal((await a.request('content/'+run+'-private')).data.text,'PRIVATE_TEXT_'+run);
 assert.equal((await a.request('benefits/'+fixtures.benefit+'/redeem')).data.code,'SECRET_CODE_'+run);check('Membro attivo riceve contenuto e codice riservati');
 const tokenB=await requestLink(b,emailB);assert.equal((await b.request('auth/verify','POST',{token:tokenB})).status,200);
 assert.equal((await a.request('me','PATCH',{favoriteId:String(fixtures.private),favorite:true})).status,200);
 assert((await a.request('me')).data.profile.favorites.includes(String(fixtures.private)));assert.deepEqual((await b.request('me')).data.profile.favorites,[]);check('Preferiti persistenti e isolati tra due membri');
 assert.equal((await a.request('me','PATCH',{role:'administrator',pp_status:'active'})).status,400);
 assert.equal((await a.request('me','PATCH',{userId:1,name:'Admin'})).status,400);check('Modifiche a ruoli, privilegi e altri utenti respinte');
 assert.equal((await a.request('me','PATCH',{name:'Nome aggiornato'})).data.profile.name,'Nome aggiornato');
 assert.equal((await a.request('me','PATCH',{requestAzzurro:true})).data.profile.azzurroRequestStatus,'pending');check('Nome e richiesta Azzurro salvati in WordPress');
 fixture('suspend',emailA);assert.equal((await a.request('content/'+run+'-private')).status,403);assert.equal((await a.request('benefits/'+fixtures.benefit+'/redeem')).status,403);
 const suspendedToken=await requestLink(a,emailA,'login');const suspended=await a.request('auth/verify','POST',{token:suspendedToken});assert.equal(suspended.data.profile.membershipState,'suspended');check('Sospensione effettiva e non annullata da nuovo accesso');
 fixture('expire-benefit');assert.equal((await b.request('benefits/'+fixtures.benefit+'/redeem')).status,404);check('Vantaggio scaduto non riscattabile');
 fixture('expire-member',emailB);assert.equal((await b.request('content/'+run+'-private')).status,403);check('Pass scaduto senza accesso ai contenuti riservati');
 const c=new Browser();const expiredEmail=run+'-expired@example.test';const expiredToken=await requestLink(c,expiredEmail);fixture('expire-token',expiredEmail);assert.equal((await c.request('auth/verify','POST',{token:expiredToken})).status,400);assert.equal(fixture('user',expiredEmail).exists,false);check('Link scaduto non crea un membro');
 const manual=fixture('manual-member',run+'-manual@example.test');assert.match(manual.number,/^PP-[0-9]{6}$/);assert.equal(manual.status,'suspended');assert.equal(manual.verified,'');check('Membro inserito da staff con numero e senza verifica email fittizia');
 fixture('change-email',emailB);assert.equal((await b.request('me')).status,401);check('Cambio email amministrativo revoca le sessioni precedenti');
 const oldSession=a.cookies.get('pp_session');assert.equal((await a.request('auth/logout','POST',{})).status,200);assert.equal((await a.request('me')).status,401);a.cookies.set('pp_session',oldSession);assert.equal((await a.request('me')).status,401);check('Logout revoca la sessione anche ripresentando il vecchio cookie');
 const invalid=new Browser();invalid.cookies.set('pp_session','1.forged');assert.equal((await invalid.request('me')).status,401);check('Cookie falsificato respinto');
 assert.equal((await anonymous.request('auth/request','POST',{name:'x'.repeat(9000)})).status,413);check('Richieste eccessive respinte');
 const hash=createHash('sha256').update(randomBytes(32)).digest('hex');
 for(let i=0;i<6;i++) { const rr=await fetch(env.WORDPRESS_API_URL+'/auth/request',{method:'POST',headers:{'Content-Type':'application/json','X-PP-Bridge':key,'X-PP-Client-IP':run},body:JSON.stringify({email:run+'-rate@example.test',purpose:'login',challenge:hash})});assert.equal(rr.status,i<5?200:429); }
 check('Limite email applicato anche agli indirizzi non registrati');
 console.log(`${count} controlli end-to-end superati.`);
} finally { fixture('cleanup');console.log('Utenti, email e contenuti di test rimossi.'); }

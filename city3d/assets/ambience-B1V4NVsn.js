import{r as e}from"./district-DZRyoXc_.js";import{I as t,P as n,Rn as r,St as i,Vn as a,Xn as o,dr as s,fr as c,g as l,jn as u,k as d,l as f,p,qn as m,vt as h}from"./three.core-Dr4GvCLB.js";import{r as g}from"./map-DYW78WQh.js";import{r as _}from"./GLTFLoader-CuLr2Uhr.js";var v=`/city3d/assets/asphalt_diff-HQwpPpzr.webp`,y=`/city3d/assets/lawn_diff-CRJ80aSz.webp`,b=`/city3d/assets/pave_diff-CEtFbWXn.webp`,x=`/city3d/assets/plaster_diff-o_LkVw-w.webp`,S={cyan:1690086,pink:16732070,lime:9428026,amber:16753183,violet:10116095},C={241241674:{wall:15982795,trim:14721412},440235898:{wall:14477538,trim:8829102}},w={A1:{osm:241241674,from:7,to:6},A2:{osm:241241674,from:6,to:5},B1:{osm:440235898,from:7,to:0}},T={lid:1,tail:2,hue:3,pulse:4},E={cat:{form:`box`,floors:3,colors:[16751982],base:16757900,band:S.cyan,awning:15226175,windows:.35,roof:`cat`},capsules:{form:`capsules`,floors:5,colors:[8378056,16765803,16751536,10467583],base:16117730,band:S.pink,awning:3122572,windows:1,roof:`garden`},robot:{form:`box`,floors:4,colors:[8368895],base:10274047,band:S.lime,awning:3499990,windows:.35,roof:`robot`},yurt:{form:`tower`,floors:4,colors:[13084415],base:14074111,band:S.cyan,awning:8015824,windows:1,roof:`yurt`},gamepad:{form:`box`,floors:4,colors:[16765562],base:16768927,band:S.pink,awning:15763997,windows:.35,roof:`gamepad`},donut:{form:`box`,floors:2,colors:[16757711],base:16763357,band:S.amber,awning:14697855,windows:1,roof:`donut`},rocket:{form:`tower`,floors:3,colors:[9429199],base:11463390,band:S.violet,awning:2068392,windows:1,roof:`rocket`}},D=[...Object.values(S),...Object.values(E).map(e=>e.awning)],ee=e=>D.indexOf(e)+1,O={cat:{side:`A1`,along:6.4,inset:.9,width:12.2,depth:10},capsules:{side:`A2`,along:13.5,inset:.4,width:10,depth:9.4},robot:{side:`A2`,along:25.5,inset:.9,width:11,depth:10},yurt:{side:`A2`,along:38.5,inset:.5,width:11,depth:11},gamepad:{side:`B1`,along:8,inset:.9,width:12,depth:10},donut:{side:`B1`,along:24,inset:.5,width:12,depth:10},rocket:{side:`B1`,along:40,inset:.25,width:10.5,depth:10.5}};function te({a:e,b:t},n){let r=t.x-e.x,i=t.z-e.z,a=Math.hypot(r,i),o=r/a,s=i/a,{minS:c,maxS:l,minD:u,maxD:d}=n??{minS:0,maxS:a,minD:-23,maxD:22},f=t=>{let n=t.x-e.x,r=t.z-e.z;return{s:n*o+r*s,d:n*s-r*o}};return{length:a,across:f,at:(t,n)=>({x:e.x+(o*t+s*n),z:e.z+(s*t-o*n)}),toRoad:Math.atan2(-s,o),inArea(e){let{s:t,d:n}=f(e);return t>=c&&t<=l&&n>=u&&n<=d}}}var{at:k,across:ne,toRoad:A,inArea:re}=te({a:{x:0,z:0},b:{x:31.54,z:-64.93}},{minS:5.5,maxS:67.5,minD:-23,maxD:22}),ie=A+Math.PI,j={lawn:-.1,sidewalk:-.017,asphalt:.023},ae=[[`ball`,10.2,6.7],[`blossom`,28.5,6.7],[`ball`,46.5,6.4],[`drop`,55.5,6.2],[`ball`,64.5,6],[`blossom`,8.5,15.5],[`drop`,10.5,-7.2],[`ball`,19.5,-7.2],[`blossom`,28.5,-7.2],[`drop`,37.5,-7.2],[`ball`,46.5,-7.2],[`blossom`,55.5,-7.2],[`drop`,64.5,-7.2],[`ball`,15,-15],[`drop`,33,-15],[`ball`,51,-15]],oe=[[8.6,5.6],[17.6,-5.6],[26.6,5.6],[35.6,-5.6],[44.6,5.6],[53.6,-5.6],[62.6,5.6]],se=[[30.3,6.7],[48.3,6.6],[12.4,-6.8],[30.3,-6.8],[48.3,-6.8]],ce=[41.5,47,52.5,58],le=[[24.4,7.5],[27.2,8.1],[32,7.9],[38.6,7.5],[41.4,7.3],[50.9,7],[44.2,11.75],[49.7,11.75],[55.2,11.6],[12.6,-8.6],[17.2,-7.5],[22,-8.2],[26,-7.4],[33.6,-7.6],[39.8,-7.7],[44,-7.8],[51.6,-7.6],[58,-7.6],[62.2,-7.9],[17,-16.2],[35.2,-16.3],[53,-16.3],[28.6,-20.6],[46.4,-20.6],[60.2,-20.4]],M={reach:.55,height:4.5},N={step:18,first:[8.6,17.6],last:[3,2],d:4.6,y:j.lawn+3.78},P={box:.37,round:.34},ue=[{s:28,d:0,y:5.3,along:[9,0],across:[0,2],pace:.2,start:.4},{s:3.2,d:30,y:4.5,along:[0,9],across:[.8,0],pace:.19,start:2.6},{s:33,d:-12,y:7.1,along:[10,0],across:[0,2.4],pace:.18,start:4.6}],de=[[27.2,8.1],[32,7.9],[41.5,11.5],[52.5,11.5],[24,-14],[17.2,-7.5]];function fe(e){let t=e;return()=>(t=t*16807%2147483647)/2147483647}var pe=e=>e>0?A:ie;function me(){let e=fe(148001),t=()=>e()*Math.PI*2,n=(n,r,i=j.lawn)=>({s:n,d:r,y:i,yaw:t(),scale:.9+e()*.22,tint:(e()-.5)*.12}),r=(e,t,n=pe(t),r=j.lawn)=>({s:e,d:t,y:r,yaw:n,scale:1,tint:0}),i=ae.map(([e,t,r])=>({kind:e,...n(t,r)})),a=oe.map(([e,t])=>r(e,t)),o=se.map(([e,t])=>r(e,t)),s=se.map(([e,t])=>r(e+1.3,t)),c=r(42,-11),l=r(29.5,12.2),u=ce.map(e=>r(e,11.7)),d=r(24,-14),f=[r(63.5,11.2),r(40,-20.5)],p=[r(22.9,12.4),r(38.2,11.8)],m=r(27.2,12.3),h=r(60.8,11.5),g=Array.from({length:16},(e,t)=>n(20+t*3,-22.4));for(let e of i.filter(e=>e.d===-15))g.push(n(e.s-1.25,e.d-.55),n(e.s+1.05,e.d-.95));for(let t=0;t<4;t++){let r=(t+.5)*Math.PI/2;g.push({...n(d.s+Math.cos(r)*.68,d.d+Math.sin(r)*.68,j.lawn+P.round),scale:.8+e()*.1})}let _=[`white`,`pink`,`amber`,`violet`],v=[];u.forEach((t,r)=>{for(let i=0;i<14;i++)v.push({kind:_[(i+r)%4],...n(t.s+(i%7-3)*.345+(e()-.5)*.08,t.d+(i<7?-.13:.13),j.lawn+P.box)})});for(let e=0;e<32;e++){let t=e<18,r=(t?e/18:(e-18+.5)/14)*Math.PI*2,i=t?1.72:1.36;v.push({kind:t?_[e%2]:_[2+e%2],...n(d.s+Math.cos(r)*i,d.d+Math.sin(r)*i,j.lawn+P.round)})}let y=[...i.map(e=>[e.s,e.d,.4]),...a.map(e=>[e.s,e.d,.3]),...o.map(e=>[e.s,e.d,1.1]),...s.map(e=>[e.s,e.d,.4]),...g.map(e=>[e.s,e.d,.7]),...f.map(e=>[e.s,e.d,.7]),...u.flatMap(e=>[-.9,0,.9].map(t=>[e.s+t,e.d,.65])),[c.s,c.d,2.1],[l.s,l.d,1],[d.s,d.d,2.5],...[...p,m,h].map(e=>[e.s,e.d,.7])],b=(e,t)=>{let n=11.54-.04945*e;return(t<0?e>8.6&&e<66&&t<-6.6&&t>-22.9:t<n?t>6.6&&t<n-1.75&&e>8.6&&e<66&&!(e>12.5&&e<22.5)&&!(e>32.5&&e<37.5):t>n+1.75&&t<12.4&&e>39.5&&e<61.5)&&!y.some(([n,r,i])=>Math.hypot(e-n,t-r)<i)},x=le.map(([r,i],a)=>{let o=[],s=5+Math.floor(e()*5);for(let c=0;c<80&&o.length<s;c++){let s=t(),c=Math.sqrt(e())*.95,l={s:r+Math.cos(s)*c,d:i+Math.sin(s)*c*.7};b(l.s,l.d)&&o.every(e=>Math.hypot(e.s-l.s,e.d-l.d)>.27)&&o.push({kind:_[(o.length%4==3?a+1:a)%4],...n(l.s,l.d)})}return o}),S=[],C=(e,t)=>{S.length<300&&b(e,t)&&S.push(n(e,t))};for(let n of i)for(let r=0;r<4;r++){let r=t(),i=.45+e()*.5;C(n.s+Math.cos(r)*i,n.d+Math.sin(r)*i)}for(let[t,n]of le)for(let r=0;r<4;r++)C(t+(e()-.5)*2.4,n+(e()-.5)*1.6);for(;S.length<300;){let t=8+e()*58,n=e()<.3?6+e()*6.5:-6-e()*17;for(let r=5+Math.floor(e()*5);r>0;r--)C(t+(e()-.5)*1.1,n+(e()-.5)*1.1)}let w=(e,t,n,r,i={})=>({s:e.s,d:e.d,yaw:e.yaw,hx:t,hz:n,fade:r,square:!1,filled:!1,sides:8,...i}),T=[...i.map(e=>w(e,.55,.55,.85*e.scale,{filled:!0,sides:10})),...g.filter(e=>e.y===j.lawn).map(e=>w(e,.4,.3,.5)),...o.map(e=>w(e,.75,.2,.35,{square:!0,filled:!0})),...s.map(e=>w(e,.18,.18,.3)),...a.map(e=>w(e,.1,.1,.28)),...u.map(e=>w(e,1.24,.29,.4,{square:!0,sides:12})),w(d,2.1,2.1,.5,{sides:20}),...f.map(e=>w(e,.44,.19,.35,{square:!0,sides:12})),w(c,1.3,.55,.55,{square:!0,filled:!0,sides:12}),w(l,.45,.25,.35,{square:!0,filled:!0}),...[...p,m].map(e=>w(e,.24,.24,.32)),w(h,.2,.2,.3)],E=e=>{let{x:t,z:n}=k(e.s,e.d-Math.sign(e.d)*M.reach);return[t,e.y+M.height,n]};return{trees:i,bushes:g,flowers:v,meadow:x,grass:S,lamps:a,benches:o,bins:s,shelter:c,rack:l,planters:u,ring:d,cabinets:f,tubs:p,basket:m,balloons:h,shades:T,wires:a.slice(1).map((e,t)=>({from:E(a[t]),to:E(e)})),grates:[9,27,45,63].flatMap(e=>[2.65,-2.65].map(t=>r(e,t,pe(t),j.asphalt))),manholes:[14,32,50].map(e=>r(e,1.4,A,j.asphalt)),dashes:Array.from({length:15},(e,t)=>r(9+t*4,0,A,j.asphalt)),curbs:[[2.88,3.05,71.7],[-2.88,2.7,70.2]].map(([e,t,n])=>({...r(t,e,A,0),length:n-t}))}}function he(e){return Object.values(w).map(({osm:t,from:n,to:r})=>{let i=e.outlines.find(e=>e.osm===t).footprint,a=i[n],o=i[r],s=Math.hypot(o.x-a.x,o.z-a.z),c=-(o.z-a.z)/s,l=(o.x-a.x)/s,u=g({x:(a.x+o.x)/2+c*.5,z:(a.z+o.z)/2+l*.5},i)?-1:1;return{osm:t,a,b:o,nx:c*u,nz:l*u}})}var ge=.6,_e=.43,F=(e,t)=>[e[0]-t[0],e[1]-t[1],e[2]-t[2]],I=(e,t,n=1)=>[e[0]+t[0]*n,e[1]+t[1]*n,e[2]+t[2]*n],L=(e,t)=>e[0]*t[0]+e[1]*t[1]+e[2]*t[2],R=(e,t)=>[e[1]*t[2]-e[2]*t[1],e[2]*t[0]-e[0]*t[2],e[0]*t[1]-e[1]*t[0]],z=e=>{let t=Math.hypot(...e)||1;return[e[0]/t,e[1]/t,e[2]/t]},ve=(e,t,n)=>{let r=Math.max(0,Math.min(1,(n-e)/(t-e)));return r*r*(3-2*r)},ye=e=>new l(e).toArray();function be(){let e=[],t=[],r=[],i=[],a=[];return{index:a,vertex(n,a,o,s=0,c=0){return e.push(...n),t.push(...a),r.push(...o),i.push(s,c,0),e.length/3-1},facet(e,t,n,r=0){let[i,o,s]=e,c=L(R(F(o,i),F(s,i)),t)<0,l=e.map((e,i)=>this.vertex(e,t,n[i],0,r));a.push(l[0],l[c?2:1],l[c?1:2])},build(){let o=new f;for(let[a,s]of Object.entries({position:e,normal:t,color:r,finish:i}))o.setAttribute(a,new n(s,3));return o.setIndex(a)}}}function xe(e){let t=_(e);return e.forEach(e=>e.dispose()),t}function B(e,t,n={}){let r=e[0].length,i=e.flat(),a=n.from??i.reduce((e,t)=>I(e,t,1/i.length),[0,0,0]),o=e=>e.map(e=>Math.round(e*1e4)).join(),s=[],c=new Map,l=0;for(let i=1;i<e.length;i++)for(let u=0;u<(n.open?r-1:r);u++){let n=(u+1)%r,d=e[i-1][u],f=e[i-1][n],p=e[i][n],m=e[i][u];for(let e of[[d,f,p],[d,p,m]]){let n=R(F(e[1],e[0]),F(e[2],e[0]));if(!(Math.hypot(...n)<1e-8)){l+=L(n,F(e[0],a)),s.push({corners:e,paint:typeof t==`function`?t(i-1,u):t});for(let t of e)c.set(o(t),I(c.get(o(t))??[0,0,0],n))}}}let u=l<0?-1:1,d=be(),f=new Map;for(let{corners:e,paint:{color:t,gloss:n=0,tint:r=0}}of s){let i=e.map(e=>{let i=`${o(e)}/${t}/${n}/${r}`;return f.has(i)||f.set(i,d.vertex(e,z(c.get(o(e)).map(e=>e*u)),ye(t),n,r)),f.get(i)});d.index.push(...u<0?[i[0],i[2],i[1]]:i)}return d.build()}var V=(e,t)=>Array.from({length:t},()=>e);function Se(e,t,n,r){return B(e.map(([e,n])=>Array.from({length:t},(r,i)=>{let a=i/t*Math.PI*2;return[Math.cos(a)*e,n,Math.sin(a)*e]})),n,r)}function Ce(e,t,n,r){return Se(Array.from({length:n+1},(t,r)=>{let i=r/n*Math.PI;return[r%n?Math.sin(i)*e:0,-Math.cos(i)*e]}),t,r)}var we=(e,t)=>new p(e.map(e=>new c(...e))).getSpacedPoints(t).map(e=>e.toArray());function Te(e,t,n,r,i=!0){let a=[0,0,0],o=e.map((r,i)=>{let o=z(F(e[Math.min(i+1,e.length-1)],e[Math.max(i-1,0)]));i||(a=Math.abs(o[1])>.9?[1,0,0]:[0,1,0]),a=z(I(a,o,-L(a,o)));let s=R(o,a),c=typeof t==`number`?t:t(i/(e.length-1));return Array.from({length:n},(e,t)=>{let i=(t+.5)/n*Math.PI*2;return I(I(r,a,Math.cos(i)*c),s,Math.sin(i)*c)})});return B(i?[V(e[0],n),...o,V(e.at(-1),n)]:o,r)}function H(e,t,n,r,i=2){return[[1,1],[-1,1],[-1,-1],[1,-1]].flatMap(([a,o],s)=>Array.from({length:i},(c,l)=>{let u=(s+(i>1?l/(i-1):.5))*Math.PI/2;return[a*(e/2-n)+Math.cos(u)*n,r,o*(t/2-n)+Math.sin(u)*n]}))}function Ee(e,t,n,r,i,a=2){let o=r*1.2,s=a*4,c=t=>H(e-o,n-o,r*.6,t,a);return B([V([0,0,0],s),c(0),H(e,n,r,r,a),H(e,n,r,t-r,a),c(t),V([0,t,0],s)],i)}function De(e,t){let n=e.getAttribute(`color`),r=e.getAttribute(`position`);for(let e=0;e<n.count;e++){let i=t(r.getX(e),r.getY(e),r.getZ(e));n.setXYZ(e,n.getX(e)*i,n.getY(e)*i,n.getZ(e)*i)}return e}function Oe(e,t){let n=e.getAttribute(`finish`),r=e.getAttribute(`position`);for(let e=0;e<n.count;e++)n.setZ(e,t(r.getX(e),r.getY(e),r.getZ(e)));return e}var ke=(e,t=0)=>De(e,(e,n)=>.62+.38*Math.max(0,Math.min(1,(n-t)/.6))),Ae={asphalt:v,lawn:y,pave:b,plaster:x};async function je(e){let t=new o,n=await Promise.allSettled(Object.values(Ae).map(e=>t.loadAsync(e))),i=n.flatMap(e=>e.status===`fulfilled`?[e.value]:[]),a=n.find(e=>e.status===`rejected`);if(a||e.aborted){if(i.forEach(e=>e.dispose()),e.aborted)return;throw a.reason}for(let e of i)e.colorSpace=r,e.wrapS=e.wrapT=u,e.anisotropy=4;return Object.fromEntries(Object.keys(Ae).map((e,t)=>[e,i[t]]))}var U=()=>({streetNight:{value:0},streetWet:{value:0},streetLow:{value:new l(.66,.84,.95)},streetHigh:{value:new l(.16,.44,.84)},streetMist:{value:new l(.5,.66,.8)},streetTime:{value:0},streetPlay:{value:0},streetBlink:{value:0}}),W=`
  uniform float streetTime, streetPlay;
  vec3 streetWind(vec2 place) {
    float phase = dot(place, vec2(.37, .53)), gust = streetTime * 1.7 + phase;
    return vec3(.49 * sin(gust) + .21 * sin(gust * 2.3 + phase), 0., .49 * cos(gust * .8 + phase) + .21 * sin(gust * 1.9)) * ${.06.toFixed(2)};
  }
  float streetTwinkle(float phase) { return .78 + .28 * cos(streetPlay * 2.2 - phase * 6.2832); }
  float streetPulse() { return .66 + .34 * cos(streetPlay * 3.1416); }
  vec3 streetHue() {
    vec3 tones[4] = vec3[4](${[S.lime,S.cyan,S.pink,S.amber].map(e=>`vec3(${new l(e).toArray().map(e=>e.toFixed(4)).join()})`).join(`, `)});
    float turn = mod(streetPlay / 4., 4.); int tone = int(turn);
    return mix(tones[tone], tones[(tone + 1) % 4], smoothstep(.5, 1., fract(turn)));
  }`,Me=`
  uniform vec2 streetHero;
  uniform float streetNight;
  varying vec3 streetWorld;
  const vec3 streetLuma = vec3(.2126, .7152, .0722);
  float streetGrain(float value, sampler2D photo, vec2 p, float strength, vec2 limits) {
    float grain = value / max(dot(textureLod(photo, p, 16.).rgb, streetLuma), .001);
    return clamp(1. + (grain - 1.) * strength, limits.x, limits.y);
  }
  float streetNear(float from, float to) { return 1. - smoothstep(from, to, distance(streetWorld.xz, streetHero)); }
`;function G(e,t,n,r,i,a,o=``){return e.customProgramCacheKey=()=>`street144/${t}`,e.onBeforeCompile=e=>{Object.assign(e.uniforms,n),e.vertexShader=e.vertexShader.replace(`#include <common>`,`#include <common>\nvarying vec3 streetWorld;\n${r[0]}`).replace(`#include <begin_vertex>`,`#include <begin_vertex>\n${r[1]}
        vec4 streetPoint = vec4(transformed, 1.);
        #ifdef USE_INSTANCING
          streetPoint = instanceMatrix * streetPoint;
        #endif
        streetWorld = (modelMatrix * streetPoint).xyz;`),e.fragmentShader=e.fragmentShader.replace(`#include <color_pars_fragment>`,`#include <color_pars_fragment>\n${Me}${i}`).replace(`#include <color_fragment>`,`#include <color_fragment>\n${a}`).replace(`#include <emissivemap_fragment>`,`#include <emissivemap_fragment>\n${o}`)},e}function Ne(t,n,r,a=U()){let o={value:n},s=G(new i({color:r}),`lawn`,{...a,streetHero:o,lawnMap:{value:t.lawn}},[``,``],`uniform sampler2D lawnMap;`,`{
      vec2 p = streetWorld.xz / 3.;
      // A second, larger scale hides the repeat of the tile; softer mips keep the far lawn from shimmering.
      float value = dot(mix(texture2D(lawnMap, p, .8).rgb, texture2D(lawnMap, p * .23 + .37, .8).rgb, .25), streetLuma);
      diffuseColor.rgb *= mix(1., streetGrain(value, lawnMap, p, .5, vec2(.9, 1.1)), streetNear(14., 42.));
    }`),c=e=>({value:new l(e)});return{lawn:s,paving:G(new i({vertexColors:!0}),`paving`,{...a,streetHero:o,asphaltMap:{value:t.asphalt},paveMap:{value:t.pave},asphaltColor:c(e.asphalt),sidewalkColor:c(e.sidewalk),pathColor:c(e.path),edgeColor:c(e.edge)},[``,``],`
    uniform sampler2D asphaltMap, paveMap;
    uniform vec3 asphaltColor, sidewalkColor, pathColor, edgeColor, streetLow, streetHigh;
    uniform float streetWet;
    float streetIs(vec3 color) { return 1. - step(.012, distance(vColor.rgb, color)); }
  `,`{
      vec2 a = streetWorld.xz / 5., p = streetWorld.xz / 3.;
      float asphalt = streetGrain(dot(texture2D(asphaltMap, a).rgb, streetLuma), asphaltMap, a, 1., vec2(.75, 1.25));
      float pave = streetGrain(dot(texture2D(paveMap, p).rgb, streetLuma), paveMap, p, 1., vec2(.75, 1.25));
      float road = streetIs(asphaltColor), walk = max(streetIs(sidewalkColor), max(streetIs(pathColor), streetIs(edgeColor)));
      diffuseColor.rgb *= mix(1., mix(mix(1., pave, walk), asphalt, road), streetNear(45., 70.));
    }`,`{
      // The road mirrors the evening sky far away; doors, the only tall things of this mesh, have a lamp of their own.
      float low = 1. - abs(normalize(streetWorld - cameraPosition).y);
      totalEmissiveRadiance += streetIs(asphaltColor) * streetWet * mix(streetHigh, streetLow, low * low) * (.04 + .4 * pow(low, 5.));
      totalEmissiveRadiance += diffuseColor.rgb * step(.15, streetWorld.y) * .9 * streetNight;
    }`)}}var Pe=`
  uniform vec3 streetLow, streetHigh;
  vec3 streetSky(vec3 ref) { return mix(streetLow, streetHigh, clamp(ref.y, 0., 1.)); }
  vec3 streetGloss(vec3 sky, float rim, float glint) { return sky * (.03 + .3 * pow(rim, 4.)) + glint * .45; }
`,Fe=`
  float streetHash(vec2 p) {
    p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32);
    return fract(p.x * p.y);
  }`,K=e=>e.toFixed(6),q=k(1,0),Ie=`
  float streetLamp(vec3 p, vec3 n) {
    mat2 turn = mat2(${K(q.x)}, ${K(q.z)}, ${K(q.z)}, ${K(-q.x)});
    vec2 place = turn * p.xz, facing = turn * n.xz;
    float side = step(0., place.y), from = mix(${K(N.first[1])}, ${K(N.first[0])}, side), last = mix(${K(N.last[1])}, ${K(N.last[0])}, side);
    float post = clamp(floor((place.x - from) / ${K(N.step)} + .5), 0., last);
    vec3 way = vec3(from + post * ${K(N.step)} - place.x, ${K(N.y)} - p.y, (2. * side - 1.) * ${K(N.d)} - place.y);
    float gap = max(length(way), .01), fall = max(0., 1. - gap / 7.5);
    return fall * fall * (.5 + .5 * dot(way / gap, vec3(facing.x, n.y, facing.y)));
  }`,Le=1.5;function Re(e,t,n=U()){return G(new i({vertexColors:!0}),`decor`,{...n,streetHero:{value:e},streetSun:{value:t.clone().normalize()}},[`
    attribute vec3 finish;
    attribute vec4 anchor;
    uniform vec2 streetHero;
    varying float streetFinish, streetWhole, streetShine;
    varying vec3 streetNormal;
    ${W}`,`
    streetFinish = finish.x; streetShine = 1.;
    if (finish.z > 0. && finish.z < 1.5) {
      #ifdef USE_INSTANCING
        // The wind blows in the world, the vertex moves in its own turned and scaled frame.
        transformed += transpose(mat3(instanceMatrix)) * streetWind(instanceMatrix[3].xz) * finish.z / dot(instanceMatrix[0].xyz, instanceMatrix[0].xyz);
      #else
        transformed += streetWind(anchor.xy) * finish.z;
        if (finish.x > .5) streetShine = streetTwinkle(finish.y);
      #endif
    }
    #ifdef USE_INSTANCING
      if (finish.z > ${2.5.toFixed(1)}) {
        float beat = .45 + .75 * sin(streetTime * 15. + float(gl_InstanceID) * 1.7);
        transformed.xy = vec2(position.x * cos(beat), position.y + abs(position.x) * sin(beat));
      } else if (finish.z > ${1.5.toFixed(1)}) {
        vec2 hub = sign(position.xz) * ${_e.toFixed(3)}, blade = position.xz - hub;
        float spin = streetTime * 26. * sign(hub.x * hub.y);
        transformed.xz = hub + vec2(blade.x * cos(spin) - blade.y * sin(spin), blade.x * sin(spin) + blade.y * cos(spin));
      }
    #endif
    float streetGap = max(0., distance(cameraPosition.xz, anchor.xy) - anchor.z);
    if (anchor.z > 0. && length(vec2(streetGap, max(0., cameraPosition.y - anchor.w))) < ${Le.toFixed(1)}) transformed = vec3(0.);
    streetWhole = 0.;
    #ifdef USE_INSTANCING
      // The car that the hero drives is around him, not in front of him.
      streetWhole = step(distance((modelMatrix * instanceMatrix[3]).xz, streetHero), .6);
    #endif
    vec3 streetTurned = normal;
    #ifdef USE_INSTANCING
      streetTurned = mat3(instanceMatrix) * streetTurned;
    #endif
    #ifdef USE_INSTANCING_COLOR
      vColor.rgb = color * mix(vec3(1.), instanceColor.rgb, finish.y);
    #endif
    streetNormal = mat3(modelMatrix) * streetTurned;`],`
    uniform vec3 streetSun;
    varying float streetFinish, streetWhole, streetShine;
    varying vec3 streetNormal;
    vec3 streetSheen;
    // The ordered 4 x 4 matrix in pixels of the screen.
    float streetBayer2(vec2 p) { p = floor(p); return fract(p.x / 2. + p.y * p.y * .75); }
    float streetBayer4(vec2 p) { return streetBayer2(p * .5) * .25 + streetBayer2(p); }
    ${Pe}${Ie}`,`{
      vec3 path = vec3(streetHero.x, 1., streetHero.y) - cameraPosition, offset = streetWorld - cameraPosition;
      float size = length(path), along = dot(offset, path) / size;
      // Only what is nearer than the hero; a bench beside him and everything flat on the ground stay whole.
      if (along > 0. && along < size - .9 && streetWorld.y > .35 && streetWhole < .5) {
        float reach = .7 * mix(.5, 1., along / size), away = length(offset - path * along / size);
        if (streetBayer4(gl_FragCoord.xy) + .03 > smoothstep(reach - .08, reach + .04, away)) discard;
      }
      vec3 n = normalize(streetNormal), view = normalize(offset), ref = reflect(view, n);
      streetSheen = step(.5, streetFinish) * streetGloss(streetSky(ref), 1. - abs(dot(view, n)), pow(max(dot(ref, streetSun), 0.), 60.) * (1. - .6 * streetNight));
      float glow = step(.5, streetFinish) * clamp((1. - streetFinish) * 2.5, 0., 1.);
      streetSheen += diffuseColor.rgb * streetNight * (1.3 * glow * streetShine + vec3(1.8, 1.25, .72) * streetLamp(streetWorld, n));
    }`,`totalEmissiveRadiance += streetSheen;`)}function ze(e,t,n=U(),r=!0){return G(e.clone(),`calm`,{...n,streetHero:{value:t},streetGrid:{value:+!!r}},[`varying vec3 streetNormal;`,`
    streetNormal = normal;
    #ifdef USE_INSTANCING
      streetNormal = mat3(instanceMatrix) * normal;
    #endif`],`
    uniform vec3 streetMist;
    uniform float streetGrid;
    varying vec3 streetNormal;
    float streetHaze;
    vec3 streetRooms;
    ${Fe}`,`{
    streetHaze = .12 + .5 * smoothstep(20., 105., distance(streetWorld.xz, streetHero));
    vec3 calm = mix(vec3(dot(diffuseColor.rgb, streetLuma)), diffuseColor.rgb, .45) * .6 + vec3(.27, .30, .33);
    diffuseColor.rgb = mix(diffuseColor.rgb, calm, .75) * (1. - streetHaze);
    diffuseColor.rgb *= mix(vec3(1.), vec3(.5, .38, .62), streetNight);
    vec3 n = abs(normalize(streetNormal));
    float across = step(n.z, n.x);
    vec2 cell = vec2(mix(streetWorld.x, streetWorld.z, across) / 2.6, (streetWorld.y - .4) / 3.1), id = floor(cell), f = abs(cell - id - .5);
    vec2 e = clamp(fwidth(cell), .01, .25), pane = 1. - smoothstep(vec2(.28, .3) - e, vec2(.28, .3) + e, f);
    float rnd = streetHash(id + across * 17.), glass = streetGrid * pane.x * pane.y * smoothstep(34., 40., distance(streetWorld.xz, streetHero));
    #ifdef USE_MAP
      vec2 swatch = floor(vMapUv * vec2(16., 4.));
      glass = max(glass, max(step(distance(swatch, vec2(11., 1.)), .5), step(distance(swatch, vec2(3., 2.)), .5)));
    #endif
    // One after another, like the windows of the new houses.
    streetRooms = mix(vec3(1., .55, .2), vec3(1., .72, .45), fract(rnd * 31.)) * glass * step(n.y, .5) * step(rnd, .24)
      * smoothstep(rnd * 2.5, rnd * 2.5 + .4, streetNight) * (1. - .8 * streetHaze);
  }`,`totalEmissiveRadiance += streetMist * streetHaze + streetRooms;`)}var Be=[`
  attribute vec4 surface, pane;
  varying vec4 streetSurface, streetPane;
  varying vec3 streetNormal;
  uniform float streetBlink;
  ${W}`,`streetSurface = surface; streetPane = pane; streetNormal = normal;
  // KZ-148c: windows and shops keep their columns in pane.x, everything else the number of its motion.
  if (surface.x < 1.5 || surface.x > 3.5) {
    if (pane.x > ${T.pulse-.5}) vColor.rgb *= streetPulse();
    else if (pane.x > ${T.hue-.5}) vColor.rgb = streetHue();
    else if (pane.x > ${T.tail-.5}) transformed.xz += surface.yz * pane.y * sin(streetPlay * 1.7);
    else if (pane.x > ${T.lid-.5}) {
      // The lid follows the round eye: the lower its edge, the wider or narrower the eye is there.
      float drop = pane.y * streetBlink, high = pane.z - drop, wide = sqrt(max(pane.z * pane.z - high * high, 0.));
      transformed += vec3(surface.y * wide, -drop, surface.z * wide);
    }
  }`],Ve=`
  uniform sampler2D plasterMap;
  uniform vec3 streetSun, streetAccents[${D.length+1}];
  varying vec4 streetSurface, streetPane;
  varying vec3 streetNormal;
  vec3 streetSheen;
  ${Pe}${Fe}
  float streetBox(vec2 p, vec2 size, float r) {
    vec2 q = abs(p) - size + r;
    return length(max(q, 0.)) + min(max(q.x, q.y), 0.) - r;
  }
  vec3 streetRainbow(float value) { return .5 + .5 * cos(6.28 * (value + vec3(0., .33, .67))); }
  float streetDisc(vec2 p, float r, float e) { return 1. - smoothstep(r - e, r + e, length(p)); }
  float streetBlock(vec2 p, vec2 size, float e) { return 1. - smoothstep(-e, e, streetBox(p, size, .01)); }
  // Five shop fillings: books, toys, fruit, flowers, pastry. p is in metres, e is one pixel.
  vec3 streetGoods(float kind, vec2 p, float seed, float e) {
    vec2 slot = vec2(p.x * 2.2, (p.y + 1.4) * 1.25), item = floor(slot);
    vec2 m = vec2((slot.x - item.x - .5) / 2.2, (slot.y - item.y) / 1.25);
    float rnd = streetHash(item + seed * 1.7), far = smoothstep(.05, .16, e);
    vec3 c, mean, bright = streetRainbow(rnd);
    e = max(e, .004);
    if (kind < .5) {
      float column = floor(p.x * 9.), tall = .4 + .25 * streetHash(vec2(column, item.y) + seed);
      vec3 cover = streetRainbow(streetHash(vec2(column, item.y + 9.) + seed)) * .75;
      c = vec3(.42, .31, .22); mean = vec3(.40, .33, .30);
      float gap = abs(fract(p.x * 9.) - .5);
      c = mix(c, abs(m.y - .24) < .025 ? cover + .3 : cover, step(m.y, tall) * step(gap, .43));
    } else if (kind < 1.5) {
      c = vec3(.45, .62, .74); mean = vec3(.50, .55, .55);
      if (rnd < .4) {
        float bear = max(streetDisc(m - vec2(0., .29), .17, e), max(streetDisc(m - vec2(-.13, .45), .065, e), streetDisc(m - vec2(.13, .45), .065, e)));
        c = mix(c, vec3(.48, .24, .10), bear);
        c = mix(c, vec3(.85, .66, .45), streetDisc(m - vec2(0., .23), .075, e));
        c = mix(c, vec3(.04), max(streetDisc(m - vec2(0., .26), .025, e), max(streetDisc(m - vec2(-.065, .35), .022, e), streetDisc(m - vec2(.065, .35), .022, e))));
      } else if (rnd < .7) {
        float stripe = step(abs(m.y - .27 + m.x * .3), .055);
        c = mix(c, mix(bright, vec3(.95), stripe), streetDisc(m - vec2(0., .27), .18, e));
      } else {
        c = mix(c, vec3(.90, .20, .16), streetBlock(m - vec2(-.09, .17), vec2(.085), e));
        c = mix(c, vec3(.12, .42, .85), streetBlock(m - vec2(.09, .17), vec2(.085), e));
        c = mix(c, vec3(.95, .68, .08), streetBlock(m - vec2(0., .345), vec2(.085), e));
      }
    } else if (kind < 2.5) {
      vec3 fruit = rnd < .25 ? vec3(.80, .07, .06) : rnd < .5 ? vec3(.95, .38, .03) : rnd < .75 ? vec3(.92, .72, .08) : vec3(.30, .62, .10);
      c = vec3(.60, .70, .50); mean = vec3(.58, .42, .20);
      vec2 row = m.y > .42 ? vec2(m.x, .46) : vec2(m.x + .07, .35);
      float ball = abs(m.x) < (m.y > .42 ? .14 : .22) ? streetDisc(vec2(mod(row.x, .14) - .07, m.y - row.y), .075, e) : 0.;
      c = mix(c, fruit, ball);
      c = mix(c, fract(m.y * 9.) < .2 ? vec3(.28, .15, .06) : vec3(.55, .33, .14), streetBlock(m - vec2(0., .18), vec2(.21, .12), e));
    } else if (kind < 3.5) {
      vec2 f = m - vec2(0., .47); float angle = atan(f.y, f.x + 1e-4);
      c = vec3(.74, .84, .80); mean = vec3(.62, .56, .52);
      c = mix(c, vec3(.16, .46, .14), max(streetDisc(m - vec2(-.07, .31), .085, e), streetDisc(m - vec2(.07, .31), .085, e)));
      c = mix(c, mix(bright, vec3(1., .35, .55), .45), streetDisc(f, .11 + .035 * cos(5. * angle), e));
      c = mix(c, vec3(.98, .74, .10), streetDisc(f, .045, e));
      c = mix(c, vec3(.72, .30, .15), streetBlock(m - vec2(0., .165), vec2(.1, .085), e));
    } else {
      c = vec3(.92, .78, .64); mean = vec3(.80, .58, .42);
      if (rnd < .5) {
        c = mix(c, vec3(.70, .34, .09), streetDisc((m - vec2(0., .2)) * vec2(1., 1.5), .19, e));
        c = mix(c, vec3(.92, .60, .24), streetDisc((m - vec2(-.02, .24)) * vec2(1., 1.9), .13, e));
      } else {
        c = mix(c, mix(vec3(.98, .92, .88), vec3(.95, .35, .55), step(.75, rnd)), max(streetDisc(m - vec2(0., .31), .14, e), streetDisc(m - vec2(0., .41), .085, e)));
        c = mix(c, vec3(.80, .06, .10), streetDisc(m - vec2(0., .5), .04, e));
        c = mix(c, vec3(.55, .28, .14), streetBlock(m - vec2(0., .17), vec2(.1, .085), e));
      }
    }
    return mix(m.y < .075 ? vec3(.80, .74, .66) : c, mean, far);
  }`,He=`{
  vec3 n = normalize(streetNormal), view = normalize(streetWorld - cameraPosition), ref = reflect(view, n);
  float kind = streetSurface.x, glossy = step(.5, kind) * step(kind, 1.5), neon = step(3.5, kind), shop = step(2.5, kind) * (1. - neon);
  float rim = 1. - abs(dot(view, n)), glint = pow(max(dot(ref, streetSun), 0.), 60.) * (1. - .6 * streetNight);
  vec3 sky = streetSky(ref);

  vec2 q = (abs(n.y) > .6 ? streetWorld.xz : abs(n.x) > abs(n.z) ? streetWorld.zy : streetWorld.xy) / 1.2;
  float grain = streetGrain(dot(texture2D(plasterMap, q).rgb, streetLuma), plasterMap, q, .3, vec2(.93, 1.06));
  diffuseColor.rgb *= mix(grain, 1., max(glossy, neon));
  streetSheen = glossy * streetGloss(sky, rim, glint) + neon * diffuseColor.rgb * mix(.6, 1.3, streetNight);
  streetSheen += glossy * clamp((kind - 1.) * 2.5, 0., 1.) * diffuseColor.rgb * 1.1 * streetNight;
  diffuseColor.rgb *= mix(1., .5, neon);

  vec2 cell = streetSurface.yz, id = floor(cell), size = vec2(streetPane.z, mix(3., 3.8, shop));
  vec2 f = (cell - id - .5) * size + vec2(0., shop * .3);
  vec2 he = mix(vec2(min(.88, size.x * .36), .95), vec2(size.x * .42, 1.2), shop);
  // pane.w carries two values: roundness and the number of the accent colour.
  float accentNumber = floor(streetPane.w / 2. + .001), roundness = streetPane.w - 2. * accentNumber;
  vec3 accent = streetAccents[int(accentNumber + .5)];
  float porthole = step(.95, roundness);
  he = mix(he, vec2(min(he.x, he.y)), porthole);
  float sd = streetBox(f, he, mix(roundness * min(he.x, he.y), .25, shop));
  float aa = clamp(fwidth(sd), .004, .2), blur = fwidth(cell.x) * size.x;
  if (kind > 1.5 && kind < 3.5 && cell.x > 0. && cell.x < streetPane.x && cell.y > 0. && cell.y < streetPane.y) {
    float rnd = streetHash(id + streetSurface.w * 7.1), glass = 1. - smoothstep(-.07 - aa, -.07 + aa, sd);
    vec3 room = mix(vec3(.07, .13, .19), vec3(.13, .20, .26), rnd);
    // Curtains at home, shelves with goods on the ground floor.
    float side = he.x - (.16 + .4 * fract(rnd * 9.));
    vec3 cloth = .6 + .4 * cos(6.28 * (fract(rnd * 5.) + vec3(0., .33, .67)));
    room = mix(room, cloth * .6 * (.85 + .15 * sin(f.x * 46.) * (1. - smoothstep(.03, .1, blur))),
      (1. - shop) * step(.45, rnd) * smoothstep(side - .03, side + .03, abs(f.x)));
    if (shop > .5) room = streetGoods(mod(floor(streetSurface.w + .5) + id.x, 5.), f, streetSurface.w + id.x * 5.3, blur) * (f.y > .8 ? .72 : 1.);
    float lamp = streetHash(id * 2.3 + streetSurface.w + 11.), order = lamp / .55, mood = fract(lamp * 37.);
    float on = mix(step(lamp, .55) * smoothstep(order * .7, order * .7 + .3, streetNight), smoothstep(0., .5, streetNight), shop);
    vec3 warm = shop > .5 ? vec3(1., .8, .58) : mood < .5 ? vec3(1., .56, .2) : mood < .75 ? vec3(1., .7, .4) : mood < .9 ? vec3(1., .42, .4) : vec3(.35, .7, 1.);
    // A lamp under the ceiling; on some sills a cat watches the street.
    vec2 bulb = f - vec2(0., he.y * .55), sill = f + vec2(-.22, he.y);
    float blot = max(blur, .02), pet = (1. - shop) * step(fract(lamp * 91.), .16) * max(max(streetDisc(sill - vec2(0., .2), .21, blot), streetDisc(sill - vec2(0., .5), .13, blot)),
      max(streetDisc(sill - vec2(-.08, .62), .05, blot), streetDisc(sill - vec2(.08, .62), .05, blot)));
    vec3 glow = warm * mix((.6 + room) * (.75 + .45 * exp(-3. * dot(bulb, bulb))), room * 1.25 + .08, shop) * (1. - .85 * pet);
    float streak = smoothstep(.78, .9, sin((f.x + f.y) * 2.2 + rnd * 6.));
    vec3 pane = mix(room, sky, mix(.22, .1, shop) + .5 * pow(rim, 3.)) + streak * mix(.12, .05, shop);
    glass *= 1. - (1. - shop) * (1. - porthole) * (1. - smoothstep(.035, .035 + aa, abs(f.x)));
    diffuseColor.rgb *= mix(.84, 1., smoothstep(.13, .6, sd));
    diffuseColor.rgb = mix(diffuseColor.rgb, vec3(.93, .92, .88), 1. - smoothstep(.13 - aa, .13 + aa, sd));
    // Light falls on the frame and the wall around the window.
    streetSheen += diffuseColor.rgb * warm * on * (1. - glass) * .7 * exp(-3.5 * max(sd, 0.));
    diffuseColor.rgb = mix(diffuseColor.rgb, pane * (1. - .7 * on), glass);
    streetSheen += glass * (glint * .4 + glow * on);
    float lit = (1. - shop) * step(.5, accentNumber) * step(.62, streetHash(id * 1.7 + streetSurface.w + 3.));
    float outline = lit * (1. - smoothstep(.05 - aa, .05 + aa, abs(sd - .22)));
    diffuseColor.rgb = mix(diffuseColor.rgb, accent * .5, outline);
    streetSheen += accent * mix(.6, 1.3, streetNight) * outline;
    // A flat striped awning: nothing may stick out below the sign line.
    float hem = 1.12 - .1 * abs(cos(f.x * 7.854)), stripe = mod(floor((f.x + .2) / .4), 2.);
    float cover = shop * (1. - smoothstep(he.x + .11 - aa, he.x + .11 + aa, abs(f.x))) * smoothstep(hem - aa, hem + aa, f.y) * (1. - smoothstep(1.72 - aa, 1.72 + aa, f.y));
    vec3 cloths = mix(accent, vec3(.95, .93, .88), mix(stripe, .5, smoothstep(.1, .25, blur))) * mix(.82, 1., smoothstep(1., 1.7, f.y));
    diffuseColor.rgb = mix(diffuseColor.rgb, cloths, cover);
    streetSheen = mix(streetSheen, cloths * warm * .4 * on, cover);
  }
}`;function Ue(e,t,n,r=U()){return G(e,`facade`,{...r,streetHero:{value:new s},plasterMap:{value:t.plaster},streetSun:{value:n.clone().normalize()},streetAccents:{value:[0,...D].map(e=>new l(e))}},Be,Ve,He,`totalEmissiveRadiance += streetSheen;`)}var J=new c(16,40,30),Y=16773586,X=14546175,We=3,Z=(e,t,n)=>[new l(e),new l(t),new l(n)],Q=(e,t,n)=>[new l(...e),new l(...t),new l(...n)],$={top:Z(3118062,2830199,1054271),hor:Z(X,16751242,3882886),mid:Z(X,11755488,3882886),shaded:Q([.84,.92,1],[.32,.12,.42],[.03,.04,.16]),cloud:Q([1.02,1.02,1.02],[1,.42,.5],[.13,.15,.42]),sun:Z(Y,11122943,11122943),fog:Z(13625851,15700879,2765200),low:Q([.66,.84,.95],[.95,.42,.42],[.2,.22,.6]),high:Q([.16,.44,.84],[.14,.1,.42],[.04,.05,.25]),mist:Q([.5,.66,.8],[.3,.13,.34],[.06,.07,.24])},Ge={color:[new l(13876479),new l(11121919)],ground:[new l(12092831),new l(8026296)],power:[2.4,2.1]};function Ke(){return new h(new m(1,32,16),new a({side:1,depthWrite:!1,fog:!1,uniforms:{top:{value:new l(3118062)},hor:{value:new l(X)},sd:{value:J.clone().normalize()},sc:{value:new l(Y)},mid:{value:new l(X)},shaded:{value:new l(.84,.92,1)},cloud:{value:new l(1.02,1.02,1.02)},band:{value:0},stars:{value:0},veil:{value:.85}},vertexShader:`
      varying vec3 d;
      void main() {
        d = position;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.);
        gl_Position.z = gl_Position.w;
      }`,fragmentShader:`
      varying vec3 d;
      uniform vec3 top, hor, sd, sc, mid, shaded, cloud;
      uniform float band, stars, veil;
      float hash2(vec2 p) {
        p = fract(p * vec2(123.34, 456.21));
        p += dot(p, p + 45.32);
        return fract(p.x * p.y);
      }
      float noise2d(vec2 p) {
        vec2 i = floor(p), f = fract(p);
        f = f * f * (3. - 2. * f);
        return mix(mix(hash2(i), hash2(i + vec2(1,0)), f.x),
                   mix(hash2(i + vec2(0,1)), hash2(i + vec2(1,1)), f.x), f.y);
      }
      float fbm(vec2 p) {
        float a = .5, s = 0.;
        for (int i = 0; i < 5; i++) { s += a * noise2d(p); p = p * 2.03 + 17.; a *= .5; }
        return s;
      }
      void main() {
        vec3 n = normalize(d);
        float y = max(n.y, 0.), s = max(dot(n, sd), 0.);
        vec3 c = mix(hor, top, pow(smoothstep(0., .6, y), .6));
        // The evening adds a lilac belt between the horizon and the top.
        c = mix(c, mid, band * smoothstep(0., .16, y) * (1. - smoothstep(.18, .5, y)));
        if (stars > 0.) {
          vec2 cell = vec2(atan(n.z, n.x + 1e-5) * 24., n.y * 40.), id = floor(cell);
          float rnd = hash2(id), size = .08 + .07 * hash2(id + 7.);
          vec2 off = cell - id - .3 - .4 * vec2(hash2(id + 3.), hash2(id + 5.));
          off.x *= sqrt(max(1. - n.y * n.y, .01)) * 1.67;
          c += vec3(.8, .85, 1.) * stars * step(.68, rnd) * (1. - smoothstep(size * .3, size, length(off))) * smoothstep(.08, .3, y);
        }
        c += sc * (pow(s, 8.) * .06 + pow(s, 90.) * .25) + sc * smoothstep(.9994, .9998, s) * 7.5;
        vec2 q = n.xz / (y + .2) * .95;
        float f = fbm(q + fbm(q * 1.7) * .6);
        float k = smoothstep(.46, .86, f) * smoothstep(.02, .2, y);
        float lightc = fbm(q + sd.xz * .25);
        vec3 cl = mix(shaded, cloud, 1. - smoothstep(.3, .8, lightc));
        gl_FragColor = vec4(mix(c, cl, k * veil), 1.);
        #include <tonemapping_fragment>
        #include <colorspace_fragment>
      }`}))}function qe(){let e=U(),n=Ke(),r=new s,i=new t(13625851),a=new l(X),o=new d(Y,3);o.position.copy(J);let c,u,f,p,m=0,h=0,g=!0,_=!1,v,y=(e,t,n,r)=>{let i=[e.getProgramInfoLog(t),e.getShaderInfoLog(n),e.getShaderInfoLog(r)];c=Error(i.filter(Boolean).join(`
`)||`Street shader failed`)},b=()=>{if(!v)return;let{object:e,after:t,renderer:n,previous:r}=v;v=void 0,n.debug.onShaderError===y&&(n.debug.onShaderError=r),e.onAfterRender=t},x=e=>{e.onBeforeRender=(e,t,n,r,i)=>{b(),v={object:i,after:i.onAfterRender,renderer:e,previous:e.debug.onShaderError},e.debug.onShaderError=y,i.onAfterRender=b}};x(n.material);let S=new Map,C=new Set;function w(t){let n=S.get(t);if(n)return n.skin;let i=new Map,a={osm:new Set,volumes:[],fade(){},facade(t,n){if(!i.has(t)){let a=ze(t,r,e,n);i.set(t,a),x(a)}return i.get(t)}};return S.set(t,{skin:a,materials:i}),a}function T(e){C.add(e),e.setSkin(w(e))}function E(e){for(let t of S.get(e)?.materials.values()??[])t.dispose();S.delete(e),C.delete(e)}function D(){let t=(e,[t,n,r])=>e.copy(t).lerp(n,m).lerp(r,h),r=(e,t,n)=>{let r=e+(t-e)*m;return r+(n-r)*h},{top:s,hor:c,mid:l,shaded:d,cloud:f,sc:p,band:g,stars:_,veil:v}=n.material.uniforms;for(let[e,n]of[[s,$.top],[c,$.hor],[l,$.mid],[d,$.shaded],[f,$.cloud],[p,$.sun]])t(e.value,n);if(g.value=r(0,.55,0),_.value=r(0,.3,1),v.value=r(.85,.6,.5),t(a,$.hor),t(i.color,$.fog),t(o.color,$.sun),o.intensity=r(3,.7,.7),u){let{fill:e,daylight:n}=u;t(e.color,[n.color,...Ge.color]),t(e.groundColor,[n.groundColor,...Ge.ground]),e.intensity=r(n.intensity,...Ge.power)}t(e.streetLow.value,$.low),t(e.streetHigh.value,$.high),t(e.streetMist.value,$.mist),e.streetNight.value=m}function ee(e,t){let n=+(e===`evening`||e===`night`),r=+(e===`night`);if(!g&&m===n&&h===r)return;let i=g?1:t/We,a=(e,t)=>e+Math.max(-i,Math.min(i,t-e));m=a(m,n),h=a(h,r),g=!1,D()}function O(){f?.(),f=void 0}return{mood:e,hero:r,sun:o,watch:x,skinOf:w,wear:T,detach:O,get shaderError(){return c},get attached(){return!!f},get night(){return m},setLook(e){p=e},attach({scene:e,renderer:t,sun:r,fill:s}){let{background:c,fog:l}=e,{toneMapping:d,toneMappingExposure:p}=t,{visible:m}=r,h=s.clone();u={fill:s,daylight:h},g=!0,f=()=>{b(),u=void 0,s.color.copy(h.color),s.groundColor.copy(h.groundColor),s.intensity=h.intensity;for(let e of C)e.setSkin(void 0);C.clear(),e.remove(n,o,o.target),Object.assign(e,{background:c,fog:l}),Object.assign(t,{toneMapping:d,toneMappingExposure:p}),r.visible=m},r.visible=!1,e.background=a,e.fog=i,t.toneMapping=7,t.toneMappingExposure=1.24,e.add(n,o,o.target)},update(e,t,a,o=0,s){if(n.position.copy(e.position),n.scale.setScalar(e.far),i.near=e.far*.55,i.far=e.far,r.set(t.x,t.z),ee(p??a.phase??`day`,o),s){for(let e of S.keys())s.includes(e)||E(e);for(let e of s)C.has(e)||T(e)}},dispose(){if(!_){_=!0,O();for(let e of[...S.keys()])E(e);n.geometry.dispose(),n.material.dispose(),o.dispose()}}}}export{ne as A,N as B,De as C,Oe as D,ve as E,te as F,E as G,me as H,fe as I,S as J,O as K,j as L,he as M,ue as N,Te as O,de as P,re as R,ye as S,Ee as T,ee as U,P as V,w as W,C as Y,xe as _,U as a,I as b,W as c,_e as d,Ce as f,ke as g,R as h,Ne as i,k as j,z as k,je as l,be as m,J as n,Re as o,we as p,T as q,Le as r,Ue as s,qe as t,ge as u,H as v,B as w,Se as x,F as y,M as z};
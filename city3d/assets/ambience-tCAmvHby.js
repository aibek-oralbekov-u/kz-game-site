import{I as e,Vn as t,dr as n,fr as r,g as i,k as a,qn as o,vt as s}from"./three.core-Dr4GvCLB.js";import{i as c,n as l}from"./surfaces-RClirtTc.js";var u=new r(16,40,30),d=16773586,f=14546175,p=3,m=(e,t,n)=>[new i(e),new i(t),new i(n)],h=(e,t,n)=>[new i(...e),new i(...t),new i(...n)],g={top:m(3118062,2830199,1054271),hor:m(f,16751242,3882886),mid:m(f,11755488,3882886),shaded:h([.84,.92,1],[.32,.12,.42],[.03,.04,.16]),cloud:h([1.02,1.02,1.02],[1,.42,.5],[.13,.15,.42]),sun:m(d,11122943,11122943),fog:m(13625851,15700879,2765200),low:h([.66,.84,.95],[.95,.42,.42],[.2,.22,.6]),high:h([.16,.44,.84],[.14,.1,.42],[.04,.05,.25]),mist:h([.5,.66,.8],[.3,.13,.34],[.06,.07,.24])},_={color:[new i(13876479),new i(11121919)],ground:[new i(12092831),new i(8026296)],power:[2.4,2.1]};function v(){return new s(new o(1,32,16),new t({side:1,depthWrite:!1,fog:!1,uniforms:{top:{value:new i(3118062)},hor:{value:new i(f)},sd:{value:u.clone().normalize()},sc:{value:new i(d)},mid:{value:new i(f)},shaded:{value:new i(.84,.92,1)},cloud:{value:new i(1.02,1.02,1.02)},band:{value:0},stars:{value:0},veil:{value:.85}},vertexShader:`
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
      }`}))}function y(){let t=c(),r=v(),o=new n,s=new e(13625851),m=new i(f),h=new a(d,3);h.position.copy(u);let y,b,x,S,C=0,w=0,T=!0,E=!1,D,O=(e,t,n,r)=>{let i=[e.getProgramInfoLog(t),e.getShaderInfoLog(n),e.getShaderInfoLog(r)];y=Error(i.filter(Boolean).join(`
`)||`Street shader failed`)},k=()=>{if(!D)return;let{object:e,after:t,renderer:n,previous:r}=D;D=void 0,n.debug.onShaderError===O&&(n.debug.onShaderError=r),e.onAfterRender=t},A=e=>{e.onBeforeRender=(e,t,n,r,i)=>{k(),D={object:i,after:i.onAfterRender,renderer:e,previous:e.debug.onShaderError},e.debug.onShaderError=O,i.onAfterRender=k}};A(r.material);let j=new Map,M=new Set;function N(e){let n=j.get(e);if(n)return n.skin;let r=new Map,i={osm:new Set,volumes:[],fade(){},facade(e,n){if(!r.has(e)){let i=l(e,o,t,n);r.set(e,i),A(i)}return r.get(e)}};return j.set(e,{skin:i,materials:r}),i}function P(e){M.add(e),e.setSkin(N(e))}function F(e){for(let t of j.get(e)?.materials.values()??[])t.dispose();j.delete(e),M.delete(e)}function I(){let e=(e,[t,n,r])=>e.copy(t).lerp(n,C).lerp(r,w),n=(e,t,n)=>{let r=e+(t-e)*C;return r+(n-r)*w},{top:i,hor:a,mid:o,shaded:c,cloud:l,sc:u,band:d,stars:f,veil:p}=r.material.uniforms;for(let[t,n]of[[i,g.top],[a,g.hor],[o,g.mid],[c,g.shaded],[l,g.cloud],[u,g.sun]])e(t.value,n);if(d.value=n(0,.55,0),f.value=n(0,.3,1),p.value=n(.85,.6,.5),e(m,g.hor),e(s.color,g.fog),e(h.color,g.sun),h.intensity=n(3,.7,.7),b){let{fill:t,daylight:r}=b;e(t.color,[r.color,..._.color]),e(t.groundColor,[r.groundColor,..._.ground]),t.intensity=n(r.intensity,..._.power)}e(t.streetLow.value,g.low),e(t.streetHigh.value,g.high),e(t.streetMist.value,g.mist),t.streetNight.value=C}function L(e,t){let n=+(e===`evening`||e===`night`),r=+(e===`night`);if(!T&&C===n&&w===r)return;let i=T?1:t/p,a=(e,t)=>e+Math.max(-i,Math.min(i,t-e));C=a(C,n),w=a(w,r),T=!1,I()}function R(){x?.(),x=void 0}return{mood:t,hero:o,sun:h,watch:A,skinOf:N,wear:P,detach:R,get shaderError(){return y},get attached(){return!!x},get night(){return C},setLook(e){S=e},attach({scene:e,renderer:t,sun:n,fill:i}){let{background:a,fog:o}=e,{toneMapping:c,toneMappingExposure:l}=t,{visible:u}=n,d=i.clone();b={fill:i,daylight:d},T=!0,x=()=>{k(),b=void 0,i.color.copy(d.color),i.groundColor.copy(d.groundColor),i.intensity=d.intensity;for(let e of M)e.setSkin(void 0);M.clear(),e.remove(r,h,h.target),Object.assign(e,{background:a,fog:o}),Object.assign(t,{toneMapping:c,toneMappingExposure:l}),n.visible=u},n.visible=!1,e.background=m,e.fog=s,t.toneMapping=7,t.toneMappingExposure=1.24,e.add(r,h,h.target)},update(e,t,n,i=0,a){if(r.position.copy(e.position),r.scale.setScalar(e.far),s.near=e.far*.55,s.far=e.far,o.set(t.x,t.z),L(S??n.phase??`day`,i),a){for(let e of j.keys())a.includes(e)||F(e);for(let e of a)M.has(e)||P(e)}},dispose(){if(!E){E=!0,R();for(let e of[...j.keys()])F(e);r.geometry.dispose(),r.material.dispose(),h.dispose()}}}}export{u as n,y as t};
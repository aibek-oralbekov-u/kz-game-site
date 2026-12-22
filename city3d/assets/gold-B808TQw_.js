import{E as e,Hn as t,Ln as n,N as r,ar as i,mt as a,p as o}from"./three.core-CrTlRhhR.js";var s=new i(-52,34,34),c=16757884,l=16752518;function u(){return new a(new t(1,32,16),new n({side:1,depthWrite:!1,fog:!1,uniforms:{top:{value:new o(3820188)},hor:{value:new o(l)},sd:{value:s.clone().normalize()},sc:{value:new o(c)}},vertexShader:`
      varying vec3 d;
      void main() {
        d = position;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.);
        gl_Position.z = gl_Position.w;
      }`,fragmentShader:`
      varying vec3 d;
      uniform vec3 top, hor, sd, sc;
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
        vec3 c = mix(hor, top, pow(smoothstep(0., .75, y), .55));
        c += sc * (pow(s, 8.) * .22 + pow(s, 90.) * .5) * .65 + sc * smoothstep(.9994, .9998, s) * 7.5;
        vec2 q = n.xz / (y + .12) * 1.15;
        float f = fbm(q + fbm(q * 1.7) * .6);
        float k = smoothstep(.48, .78, f) * smoothstep(.02, .16, y);
        float lightc = fbm(q + sd.xz * .25);
        vec3 cl = mix(hor * .72 + .1, 1.05 * mix(vec3(1.), sc, .45), 1. - smoothstep(.3, .75, lightc));
        cl = mix(cl, top * 2.2 + .02, .5);
        gl_FragColor = vec4(mix(c, cl, k * .88), 1.);
        #include <tonemapping_fragment>
        #include <colorspace_fragment>
      }`}))}function d(){let t=u(),n=new r(14258072),i=new e(c,8.4),a,d,f=!1;return{get shaderError(){return d},attach({scene:e,renderer:r,sun:s,fill:c}){let{background:u,fog:f,environment:p,environmentIntensity:m}=e,{toneMapping:h,toneMappingExposure:g}=r,{autoReset:_}=r.info,v=s.visible,y=c.intensity,b=c.color.clone(),x=c.groundColor.clone(),S,C=(e,t,n,r)=>{let i=[e.getProgramInfoLog(t),e.getShaderInfoLog(n),e.getShaderInfoLog(r)];d=Error(i.filter(Boolean).join(`
`)||`Street sky shader failed`)};t.material.onBeforeRender=()=>{S=r.debug.onShaderError,r.debug.onShaderError=C};let w=()=>{r.debug.onShaderError===C&&(r.debug.onShaderError=S)};t.onAfterRender=w,a=()=>{w(),e.remove(t,i,i.target),Object.assign(e,{background:u,fog:f,environment:p,environmentIntensity:m}),Object.assign(r,{toneMapping:h,toneMappingExposure:g}),r.info.autoReset=_,s.visible=v,c.intensity=y,c.color.copy(b),c.groundColor.copy(x)},s.visible=!1,e.environment=null,e.environmentIntensity=1.15,c.intensity=2.35,c.color.setHex(16172259),c.groundColor.setHex(16761256),e.background=new o(l),e.fog=n,r.toneMapping=4,r.toneMappingExposure=.92,r.info.autoReset=!1,e.add(t,i,i.target)},update(e,r){t.position.copy(e.position),t.scale.setScalar(e.far),n.near=e.far/7,n.far=e.far,i.target.position.set(r.x,0,r.z),i.position.copy(i.target.position).add(s)},dispose(){f||(f=!0,a?.(),t.geometry.dispose(),t.material.dispose(),i.dispose())}}}export{d as createStreet};
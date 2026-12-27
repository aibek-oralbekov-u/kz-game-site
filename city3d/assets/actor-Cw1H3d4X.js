const __vite__mapDeps=(i,m=__vite__mapDeps,d=(m.f||(m.f=["assets/people-assets-DyKX3OO6.js","assets/character-e-DFXdCcwk.js"])))=>i.map(i=>d[i]);
import{i as e}from"./street-CFunVlWl.js";import{Yn as t,ft as n,vt as r}from"./three.core-Dr4GvCLB.js";import{a as i,i as a,l as o,r as s,u as c}from"./assets-CL9XaOj3.js";import{t as l}from"./preload-helper-CuXTKzP0.js";import{n as u}from"./roles-B9KjJhQ0.js";import{r as d}from"./appearance-36N9xFGF.js";import{a as f,o as p,r as m}from"./shader-patches-BaasFFwk.js";var h=`/city3d/assets/bear-CP_K7Jss.glb`,g=`/city3d/assets/bedSingle-B9NOEjJt.glb`,_=`/city3d/assets/books-CG9tFN5j.glb`,v=`/city3d/assets/chair-yDxv6fF4.glb`,y=`/city3d/assets/desk-iH0MYlC0.glb`,b=`/city3d/assets/table-BAd9vipQ.glb`,x=`/city3d/assets/character-feminine-DLgz91BO.glb`,S=`/city3d/assets/character-medium-c7ChaVe9.glb`,C=`/city3d/assets/bench-gwNlFNvW.glb`,w=`/city3d/assets/plantSmall2-Ce0ITKt9.glb`,T=Object.assign({"../../../play3d-assets/interiors-c/furniture-kit/bear.glb":h,"../../../play3d-assets/interiors-c/furniture-kit/bedSingle.glb":g,"../../../play3d-assets/interiors-c/furniture-kit/books.glb":_,"../../../play3d-assets/interiors-c/furniture-kit/chair.glb":v,"../../../play3d-assets/interiors-c/furniture-kit/desk.glb":y,"../../../play3d-assets/interiors-c/furniture-kit/table.glb":b,"../../../play3d-assets/interiors-c/protagonists/character-feminine.glb":x,"../../../play3d-assets/interiors-c/protagonists/character-medium.glb":S}),E=Object.assign({"../../../play3d-assets/kenney/furniture-kit/bench.glb":C,"../../../play3d-assets/kenney/furniture-kit/bookcaseOpen.glb":c,"../../../play3d-assets/kenney/furniture-kit/kitchenBar.glb":o,"../../../play3d-assets/kenney/furniture-kit/plantSmall2.glb":w});async function D(e,t){if(e===`blocky-characters`)return i(e,t,t===`character-b`?void 0:(await l(async()=>{let{urls:e}=await import(`./people-assets-DyKX3OO6.js`);return{urls:e}},__vite__mapDeps([0,1]))).urls);let r=T[`../../../play3d-assets/interiors-c/${e}/${t}.glb`]??E[`../../../play3d-assets/kenney/${e}/${t}.glb`];if(!r)throw Error(`Missing interior asset: ${e}/${t}`);return a(new n).loadAsync(r)}function O(e,t){return/doctor|nurse|dentist|pharmacist/.test(e.characterId)?15266542:/clerk|greeter|operator|receptionist/.test(e.characterId)?5405065:t}function k(e,t){let n=t===`character-i`,r=e.clone();r.name=`neighbor-boy-head`;let i=`kz133-young-head-${n?`i`:`ac`}-1`;return p(r,i,()=>({fragment:[m(`map_fragment`,`
      #ifdef USE_MAP
        vec2 headUv = fract(vMapUv);
        vec2 cleanUv = vec2(192.0, 320.0) / 1024.0;
        bool darkFeature = false;
        if (headUv.y < 154.0 / 1024.0 || (headUv.y < 180.0 / 1024.0
          && (headUv.x < 146.0 / 1024.0 || headUv.x > 242.0 / 1024.0))) {
          darkFeature = true;
        } else if (headUv.x > 146.0 / 1024.0 && headUv.x < 242.0 / 1024.0
          && headUv.y > 184.0 / 1024.0 && headUv.y < 208.0 / 1024.0) {
          ${n?`
            darkFeature = headUv.y > 187.0 / 1024.0 && headUv.y < 203.0 / 1024.0
              && ((headUv.x > 154.0 / 1024.0 && headUv.x < 171.0 / 1024.0)
                || (headUv.x > 215.0 / 1024.0 && headUv.x < 232.0 / 1024.0));
          `:`cleanUv = headUv;`}
        }
        if (darkFeature) cleanUv = vec2(${n?`164.0, 185.0`:`162.0, 195.0`}) / 1024.0;
        ${f(`cleanUv`,e=>`
          ${n?`if (darkFeature) sampledDiffuseColor.rgb *= vec3(0.6, 0.32, 0.15);`:``}
          ${e}
        `,i)}
      #endif
    `)]})),r}async function A(n,i){let a=n;n.model===`character-d`&&(n={...n,model:d(n.seed).model}),n={...n,model:u(n.characterId,n.model)},n.model!==a.model&&(n={...n,kit:`blocky-characters`});let o=n.model===a.model?i:void 0,c=o??await D(n.kit,n.model),l=await e(n.model,n.height,c),f=new Map,p=new Map,m=O(n,d(n.seed).shirt);return l.object.traverse(e=>{if(!(e instanceof r))return;e.geometry=e.geometry.clone();let i=e=>{let n=f.get(e);if(!n){n=e.clone(),f.set(e,n);for(let[e,r]of Object.entries(n))if(r instanceof t){let t=p.get(r);t||(t=r.clone(),t.needsUpdate=!0,p.set(r,t)),n[e]=t}}return n};if(e.material=Array.isArray(e.material)?e.material.map(i):i(e.material),n.characterId===`neighbor-boy-placeholder`&&e.name===`head`){let t=e=>k(e,n.model);e.material=Array.isArray(e.material)?e.material.map(t):t(e.material)}if(/torso/.test(e.name)){let t=e.material.clone();t.color.setHex(m),e.material=t}}),l.update(.2,0),o||s(c.scene),l}export{D as n,A as t};
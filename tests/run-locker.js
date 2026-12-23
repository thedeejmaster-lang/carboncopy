const {Miniflare}=require('miniflare');const fs=require('fs');module.exports=async port=>{const mf=new Miniflare({modules:true,script:fs.readFileSync(__dirname+'/../locker/worker.js','utf8'),r2Buckets:['BUCKET'],bindings:{TEST:'1'},port,host:'127.0.0.1',compatibilityDate:'2026-01-01'});await mf.ready;return mf};
if(require.main===module)module.exports(8787).then(()=>console.log('up'));

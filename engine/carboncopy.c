#define ZSTD_STATIC_LINKING_ONLY
#include "zstd.h"
#include <stdlib.h>
#define X(n) __attribute__((export_name(#n)))
X(alloc) void* a_(size_t n){return malloc(n);}
X(release) void f_(void*p){free(p);}
X(bound) size_t b_(size_t n){return ZSTD_compressBound(n);}
static int lg(size_t n){int k=10;while(k<30&&((size_t)1<<k)<n)k++;return k;}
X(pack) size_t p_(void*d,size_t dn,const void*s,size_t n,const void*r,size_t rn,int level){
 ZSTD_CCtx*c=ZSTD_createCCtx();if(!c)return 0;ZSTD_CCtx_setParameter(c,ZSTD_c_compressionLevel,level);
 if(rn){ZSTD_CCtx_setParameter(c,ZSTD_c_windowLog,lg(n+rn));ZSTD_CCtx_setParameter(c,ZSTD_c_enableLongDistanceMatching,1);ZSTD_CCtx_setParameter(c,ZSTD_c_ldmHashLog,22);ZSTD_CCtx_refPrefix(c,r,rn);}
 ZSTD_CCtx_setPledgedSrcSize(c,n);size_t k=ZSTD_compress2(c,d,dn,s,n);ZSTD_freeCCtx(c);return ZSTD_isError(k)?0:k;}
X(open) size_t o_(void*d,size_t dn,const void*s,size_t n,const void*r,size_t rn){
 ZSTD_DCtx*c=ZSTD_createDCtx();if(!c)return 0;ZSTD_DCtx_setParameter(c,ZSTD_d_windowLogMax,30);if(rn)ZSTD_DCtx_refPrefix(c,r,rn);
 size_t k=ZSTD_decompressDCtx(c,d,dn,s,n);ZSTD_freeDCtx(c);return ZSTD_isError(k)?0:k;}
#include <stdint.h>
#include <string.h>
static uint64_t st_(const uint8_t*p,size_t n){uint64_t h=0x9E3779B97F4A7C15ull^n;while(n>=8){uint64_t v;memcpy(&v,p,8);h=(h^(v*0xC2B2AE3D27D4EB4Full));h=((h<<31)|(h>>33))*0x9E3779B185EBCA87ull;p+=8;n-=8;}while(n--)h=(h^*p++)*0x100000001B3ull;h^=h>>32;h*=0xD6E8FEB86659FD93ull;h^=h>>32;return h;}
#define M 0x2F0B4C47u
static uint32_t wk_(const uint8_t*p,size_t n){uint32_t h=0;while(n--)h=h*M+*p+++1;return h;}
X(sig) size_t s_(const uint8_t*p,size_t n,uint32_t bs,uint32_t*o){size_t c=n/bs;for(size_t i=0;i<c;i++){const uint8_t*q=p+i*bs;uint64_t s=st_(q,bs);*o++=wk_(q,bs);*o++=(uint32_t)s;*o++=(uint32_t)(s>>32);}return c;}
// ops: literal bytes, block index, block count
X(match) size_t m_(const uint8_t*p,size_t n,const uint32_t*g,uint32_t c,uint32_t bs,uint32_t*ops,uint8_t*lit,uint32_t*litn){
 int k=12;while(k<22&&(1u<<k)<c*2)k++;int32_t*hd=malloc(4u<<k),*nx=malloc(4*(size_t)c+4);if(!hd||!nx){free(hd);free(nx);return (size_t)-1;}memset(hd,255,4u<<k);
 #define H(w) (((w)*2654435769u)>>(32-k))
 for(uint32_t i=0;i<c;i++){uint32_t w=g[i*3],h=H(w);int32_t j=hd[h];int d=0,dup=0;while(j>=0&&d++<8){if(!memcmp(g+j*3,g+i*3,12)){dup=1;break;}j=nx[j];}if(!dup){nx[i]=hd[h];hd[h]=i;}}
 uint32_t pw=1;for(uint32_t i=0;i<bs;i++)pw*=M;
 size_t i=0,l=0,ln=0,no=0;int64_t ex=-1;uint32_t w=0;int have=0;
 while(i+bs<=n){if(!have){w=wk_(p+i,bs);have=1;}
  int64_t f=-1;uint64_t s=0;int hs=0;
  if(ex>=0&&ex<c&&g[ex*3]==w){s=st_(p+i,bs);hs=1;if(g[ex*3+1]==(uint32_t)s&&g[ex*3+2]==(uint32_t)(s>>32))f=ex;}
  if(f<0){int d=0;for(int32_t j=hd[H(w)];j>=0&&d<64;j=nx[j],d++)if(g[j*3]==w){if(!hs){s=st_(p+i,bs);hs=1;}if(g[j*3+1]==(uint32_t)s&&g[j*3+2]==(uint32_t)(s>>32)){f=j;break;}}}
  if(f>=0){size_t q=i-l;if(!q&&no&&ops[no*3-2]+ops[no*3-1]==(uint32_t)f)ops[no*3-1]++;else{memcpy(lit+ln,p+l,q);ln+=q;ops[no*3]=q;ops[no*3+1]=f;ops[no*3+2]=1;no++;}i+=bs;l=i;ex=f+1;have=0;continue;}
  if(i+bs<n)w=w*M+p[i+bs]+1-pw*(p[i]+1);i++;}
 memcpy(lit+ln,p+l,n-l);ln+=n-l;*litn=ln;free(hd);free(nx);return no;}

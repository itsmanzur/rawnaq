/**
 * Draws the pictures of the template library (assets/img/library). They are our
 * own work, under the plugin's licence.
 *
 *   node bin/library-art.cjs [name …]   writes <name>.png in the current folder
 *
 * Save them as WebP (quality 80) to use them. Needs Playwright with Chromium.
 */
const {chromium}=require('playwright');const fs=require('fs');
let seed=7;const R=()=>{seed=(seed*16807)%2147483647;return seed/2147483647};const rr=(a,b)=>a+(b-a)*R();
const r=(x,y,w,h,f,o='')=>`<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="${f}" ${o}/>`;
const p=(d,f,o='')=>`<path d="${d}" fill="${f}" ${o}/>`;
const poly=(pts,f,o='')=>`<polygon points="${pts.map(q=>q.join(',')).join(' ')}" fill="${f}" ${o}/>`;
const l=(x1,y1,x2,y2,s,w=2,o='')=>`<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${s}" stroke-width="${w}" ${o}/>`;
const g=(id,stops,x2=0,y2=1)=>`<linearGradient id="${id}" x1="0" y1="0" x2="${x2}" y2="${y2}">${stops.map(([o,c,a=1])=>`<stop offset="${o}" stop-color="${c}" stop-opacity="${a}"/>`).join('')}</linearGradient>`;
const tree=(x,y,s,c,c2)=>{let o=l(x,y,x,y-s*1.1,'#4a3f35',s*.035);for(let i=0;i<26;i++){const a=rr(0,6.28),d=Math.sqrt(R())*s*.42;o+=`<circle cx="${x+Math.cos(a)*d}" cy="${y-s*1.15+Math.sin(a)*d*.85}" r="${rr(.09,.2)*s}" fill="${i%3?c:c2}" opacity=".9"/>`}return o};
const cypress=(x,y,h,c)=>p(`M${x} ${y} C${x-h*.13} ${y-h*.2} ${x-h*.09} ${y-h*.75} ${x} ${y-h} C${x+h*.09} ${y-h*.75} ${x+h*.13} ${y-h*.2} ${x} ${y}Z`,c);
const person=(x,y,h,c)=>`<g fill="${c}"><circle cx="${x}" cy="${y-h*.92}" r="${h*.075}"/><path d="M${x-h*.11} ${y-h*.8}q${h*.11} ${-h*.06} ${h*.22} 0l${h*.02} ${h*.4}h${-h*.05}l${-h*.02} ${h*.4}h${-h*.06}l${-h*.02} ${-h*.36}l${-h*.03} ${h*.36}h${-h*.06}l${-h*.01} ${-h*.4}h${-h*.04}z"/></g>`;
const S={};
S.hill=[2000,1250,()=>{ // long house on a slope at dusk
 let d=g('sky',[[0,'#8fa3a8'],[.45,'#d8c9b4'],[.75,'#efc99a'],[1,'#e8b283']])+g('win',[[0,'#fbe3b0'],[1,'#eaa95a']])+g('gr',[[0,'#4f5d4c'],[1,'#27332e']])+g('con',[[0,'#d9d0c3'],[1,'#a99d8e']])+g('sh',[[0,'#1d2624',.55],[1,'#1d2624',0]]);
 let s=r(0,0,2000,1250,'url(#sky)');
 s+=`<circle cx="1480" cy="560" r="86" fill="#f8e6c4" opacity=".85"/><circle cx="1480" cy="560" r="210" fill="#f8e6c4" opacity=".22" filter="url(#b30)"/>`;
 s+=p('M0 700 C300 560 520 640 820 590 S1500 660 2000 540V1250H0Z','#a7a79a','opacity=".75"');
 s+=p('M0 790 C420 690 700 760 1100 715 S1700 760 2000 670V1250H0Z','#7d8778');
 for(let i=0;i<30;i++)s+=cypress(rr(0,2000),rr(770,800),rr(50,120),'#5c6a5b');
 s+=p('M0 960 C500 860 900 905 1300 880 S1800 860 2000 830V1250H0Z','url(#gr)');
 // house
 s+=r(520,868,1050,60,'#1f2a27','opacity=".45" filter="url(#b12)"');
 s+=r(560,690,900,200,'#2c2a27'); 
 for(let i=0;i<11;i++){s+=r(580+i*78,706,70,184,'url(#win)');}
 s+=r(660,790,44,100,'#8a5a33','opacity=".5"')+r(1010,810,120,8,'#7a4d2b')+r(1022,818,6,72,'#7a4d2b')+r(1112,818,6,72,'#7a4d2b')+person(930,890,112,'#4a3322');
 s+=`<path d="M1230 706v52" stroke="#5a3a22" stroke-width="3"/><path d="M1206 780a24 24 0 0 1 48 0z" fill="#5a3a22"/>`;
 s+=poly([[470,660],[1560,660],[1560,694],[470,694]],'url(#con)')+r(470,690,1090,10,'#1d2422','opacity=".5"');
 s+=r(760,520,470,142,'#b06f50')+r(760,520,470,142,'url(#vf)');for(let i=0;i<47;i++)s+=l(765+i*10,520,765+i*10,662,'#8d5239',2,'opacity=".55"');
 s+=r(840,556,150,74,'url(#win)')+r(912,556,4,74,'#3a2a20')+r(1090,556,90,74,'#46565a')+r(740,504,510,20,'#d9d0c3');
 s+=r(1460,694,90,196,'#cfc5b6')+r(470,694,40,215,'#c9bfb0');
 s+=poly([[300,905],[580,885],[1560,885],[1700,900],[1640,930],[380,940]],'#c8bda9')+r(380,930,1260,14,'#3c443c','opacity=".5"');
 s+=p('M560 940 L460 1250 H1100 L900 940Z','#d8a76a','opacity=".22" filter="url(#b30)"');
 for(let i=0;i<7;i++)s+=poly([[930-i*26,960+i*44],[1060-i*20,960+i*44],[1066-i*20,984+i*44],[922-i*28,984+i*44]],'#b7ad9b',`opacity="${.9-i*.05}"`);
 s+=tree(300,960,300,'#3f4f41','#55684f')+tree(1710,930,360,'#3a4a3e','#4f624b')+tree(1870,960,230,'#445443','#5f7056');
 for(let i=0;i<260;i++){const x=rr(0,2000),y=rr(960,1250);s+=l(x,y,x+rr(-8,8),y-rr(14,44),i%4?'#3b4a3d':'#8c8a62',rr(1.5,3.5),'opacity=".7"')}
 return[d,s]}];
S.pavilion=[2000,1250,()=>{ // columns and pool
 let d=g('sky',[[0,'#cfd6d2'],[.6,'#eee4d5'],[1,'#f3dcc0']])+g('wat',[[0,'#8b9d9b'],[1,'#34484a']])+g('col',[[0,'#f4eee4'],[.55,'#ddd2c2'],[1,'#a89a88']],1,0)+g('back',[[0,'#c9b8a0'],[1,'#b29c80']]);
 const pav=()=>{let q=r(260,330,1480,36,'#efe7da')+r(260,366,1480,14,'#9b8d7b')+r(330,380,1340,390,'url(#back)');
  q+=r(720,470,170,300,'#3b4644')+r(728,478,154,292,'#5f6f6c')+p('M1100 770V560a90 90 0 0 1 180 0V770Z','#46362b')+p('M1116 770V562a74 74 0 0 1 148 0V770Z','#e6b36c');
  for(let i=0;i<11;i++){const x=300+i*138;q+=poly([[x+34,380],[x+140,380],[x+34,640]],'#8f7c64','opacity=".28"');q+=r(x,380,34,390,'url(#col)')}
  return q+person(960,770,150,'#2f3835')+person(1010,770,140,'#7a5442')};
 let s=r(0,0,2000,1250,'url(#sky)')+p('M0 620 C260 520 520 600 760 540 S1500 500 2000 590V800H0Z','#b4bdb2','opacity=".8"');
 for(let i=0;i<9;i++)s+=cypress(120+i*230+rr(-40,40),780,rr(260,420),i%2?'#5d6e5e':'#6f7f6b');
 s+=r(0,770,2000,34,'#d9cdbb')+pav();
 s+=r(0,804,2000,446,'url(#wat)')+`<g transform="translate(0 1578) scale(1 -1)" opacity=".42" filter="url(#b3)">${pav()}</g>`;
 for(let i=0;i<70;i++){const y=rr(815,1240),w=rr(60,360)*(y/1100);s+=r(rr(-50,2000),y,w,rr(1,3.4),'#f3ebdd',`opacity="${rr(.08,.35)}"`)}
 s+=r(0,798,2000,10,'#f3ecdf')+poly([[0,1130],[620,1250],[0,1250]],'#cdbfa9')+poly([[0,1130],[620,1250],[640,1238],[0,1112]],'#efe6d8');
 return[d,s]}];
S.interior=[1600,1200,()=>{
 let d=g('wall',[[0,'#e9dfd0'],[1,'#d3c3ae']])+g('fl',[[0,'#b98f6b'],[1,'#8a6246']])+g('out',[[0,'#cfe0dd'],[1,'#f3e2c2']])+g('beam',[[0,'#fff3d6',.75],[1,'#fff3d6',.05]],-.6,1);
 let s=r(0,0,1600,900,'url(#wall)')+r(0,880,1600,320,'url(#fl)');
 for(let i=-14;i<=14;i++)s+=l(800+i*70,880,800+i*190,1200,'#6f4c36',2,'opacity=".35"');
 s+=r(0,868,1600,14,'#c9b89f');
 for(const x of[180,560,940]){s+=p(`M${x} 868V430a150 150 0 0 1 300 0V868Z`,'#b9a78f')+p(`M${x+16} 868V432a134 134 0 0 1 268 0V868Z`,'url(#out)');
  s+=`<clipPath id="c${x}"><path d="M${x+16} 868V432a134 134 0 0 1 268 0V868Z"/></clipPath><g clip-path="url(#c${x})">${p(`M${x} 760c80-60 180-20 300-70v200h-300z`,'#7f907a')}${tree(x+rr(80,220),860,260,'#5f735c','#7f9173')}</g>`;
  s+=r(x+148,300,5,568,'#8b7a66')+r(x+16,600,268,5,'#8b7a66');
  s+=poly([[x+40,882],[x+270,882],[x+430,1200],[x+110,1200]],'#ffe9bf','opacity=".38" filter="url(#b3)"')}
 s+=r(1320,250,190,618,'#a65f43')+r(1320,250,190,618,'url(#vf)')+r(1355,330,120,8,'#f0e4d2')+r(1355,480,120,8,'#f0e4d2')+r(1355,630,120,8,'#f0e4d2');
 for(const[y,c]of[[330,'#33453f'],[480,'#e6d3b3'],[630,'#33453f']])for(let i=0;i<5;i++){const h=rr(60,92);s+=r(1362+i*17,y-h,13,h,i%2?c:'#d9b48a')}
 s+=`<path d="M820 0V250" stroke="#3a322b" stroke-width="4"/><path d="M710 330a110 90 0 0 1 220 0z" fill="#2e3b38"/><ellipse cx="820" cy="331" rx="110" ry="10" fill="#f7d08a"/>`;
 s+=`<ellipse cx="820" cy="1060" rx="420" ry="70" fill="#e4d5be"/><ellipse cx="820" cy="1060" rx="360" ry="54" fill="none" stroke="#b9775a" stroke-width="6"/>`;
 s+=r(610,960,420,20,'#5b3d2a')+r(640,980,14,86,'#4a3021')+r(986,980,14,86,'#4a3021')+`<ellipse cx="820" cy="958" rx="46" ry="8" fill="#e9dfd0"/><path d="M792 956v-40q28-18 56 0v40z" fill="#b9775a"/><path d="M820 916c-10-60-46-70-50-110M820 916c4-70 34-80 44-130M820 916c0-60-6-90-2-140" stroke="#5f735c" stroke-width="5" fill="none"/>`;
 s+=`<g><path d="M330 1090l26-150h210l26 150" fill="none" stroke="#3a2a20" stroke-width="12"/><path d="M336 760q130-40 250 0l-14 190H350z" fill="#33453f"/><rect x="330" y="930" width="262" height="46" rx="18" fill="#3f544d"/></g>`;
 s+=`<ellipse cx="460" cy="1096" rx="190" ry="16" fill="#3a2618" opacity=".35" filter="url(#b12)"/>`;
 return[d,s]}];
S.tower=[1200,1500,()=>{
 let d=g('sky',[[0,'#d6dcd6'],[1,'#f0dfc6']])+g('a',[[0,'#c98566'],[1,'#a5634a']])+g('b',[[0,'#8f523c'],[1,'#6f3f2f']]);
 let s=r(0,0,1200,1500,'url(#sky)')+`<circle cx="930" cy="270" r="96" fill="#fbf0da" opacity=".9"/>`;
 s+=r(0,980,260,520,'#c3bdae')+r(980,900,220,600,'#b9b5a6')+r(60,860,110,640,'#cdc7b8');
 // two faces of the building
 const X=300,Y=250,W=460,D=210,H=1180;
 s+=poly([[X,Y],[X+W,Y-0],[X+W,Y+H],[X,Y+H]],'url(#a)')+poly([[X+W,Y],[X+W+D,Y+90],[X+W+D,Y+H-30],[X+W,Y+H]],'url(#b)');
 for(let f=0;f<10;f++){const y=Y+50+f*108;
  for(let c=0;c<3;c++){const x=X+34+c*142,open=(f+c)%3===0;s+=p(`M${x} ${y+82}V${y+24}a54 24 0 0 1 108 0V${y+82}Z`,'#4d2c21')+p(`M${x+8} ${y+82}V${y+27}a46 19 0 0 1 100 0V${y+82}Z`,open?'#f0bd74':'#5b6a68');
   s+=poly([[x+8,y+82],[x+8,y+40],[x+60,y+82]],'#2c1a14','opacity=".28"');
   s+=r(x-8,y+80,124,8,'#ecdcc6');for(let k=0;k<13;k++)s+=r(x-6+k*9.6,y+56,2.4,26,'#ecdcc6');s+=r(x-8,y+54,124,4,'#ecdcc6');
   if((f*3+c)%4===1)for(let k=0;k<6;k++)s+=`<circle cx="${x+14+k*9}" cy="${y+54-rr(0,10)}" r="${rr(6,11)}" fill="${k%2?'#5f735c':'#7c8f6d'}"/>`}
  for(let c=0;c<3;c++){const x=X+W+22+c*62,o=(x-X-W)/D*90*(1-f/12);s+=poly([[x,y+10+o],[x+36,y+16+o],[x+36,y+80+o*.9],[x,y+76+o*.9]],(f+c)%4===0?'#e0a45f':'#3c2620')}}
 s+=poly([[X-14,Y-18],[X+W,Y-18],[X+W+D+14,Y+78],[X+W+D+14,Y+96],[X+W,Y],[X-14,Y]],'#ecdcc6');
 s+=r(0,1410,1200,90,'#8a8576')+r(0,1404,1200,8,'#d9d0c0')+tree(170,1420,250,'#51634f','#6d7f66')+tree(1060,1424,300,'#485a49','#62755c')+person(560,1424,74,'#2a2f2d')+person(600,1424,70,'#7a4a38')+person(860,1430,78,'#33453f');
 return[d,s]}];
S.court=[1600,1200,()=>{
 let d=g('sky',[[0,'#bfd0d0'],[1,'#f2e5d0']])+g('w',[[0,'#f3ece0'],[1,'#dccdb7']])+g('w2',[[0,'#cdbca4'],[1,'#b29c80']]);
 let s=r(0,0,1600,1200,'url(#sky)');
 s+=poly([[0,120],[400,330],[400,900],[0,1140]],'url(#w2)')+poly([[1600,120],[1200,330],[1200,900],[1600,1140]],'#e9dcc8')+r(400,330,800,570,'url(#w)');
 s+=poly([[0,96],[400,312],[1200,312],[1600,96],[1600,126],[1200,334],[400,334],[0,126]],'#b06a4c');
 s+=poly([[0,1140],[400,900],[1200,900],[1600,1140],[1600,1200],[0,1200]],'#d8c4a6');
 for(let i=1;i<9;i++)s+=l(400+i*89,900,i*178-0,1200,'#b79f7d',2,'opacity=".6"');for(const y of[935,985,1050,1130])s+=l(400-(y-900)*1.67,y,1200+(y-900)*1.67,y,'#b79f7d',2,'opacity=".6"');
 for(let i=0;i<4;i++){const x=440+i*190;s+=p(`M${x} 900V640a75 75 0 0 1 150 0V900Z`,'#54433a')+p(`M${x+14} 900V646a61 61 0 0 1 122 0V900Z`,i===1?'#e9b56f':'#6f5c4c');s+=r(x+30,410,90,110,'#5b6a68')+r(x+30,410,90,110,'none','stroke="#a65f43" stroke-width="8"')+r(x+20,520,110,8,'#b9a78f')}
 for(let i=0;i<3;i++){const x=40+i*120,k=i*63;s+=poly([[x,1116-k*1.1],[x,640-k*.5+60],[x+30,600-k*.4+40],[x+66,640-k*.4],[x+66,1078-k*1.1]],'#5a483c')}
 s+=poly([[1600,1140],[1200,900],[1200,520],[1600,760]],'#a58f74','opacity=".35"');
 s+=`<ellipse cx="800" cy="1040" rx="250" ry="52" fill="#a9977c"/><ellipse cx="800" cy="1030" rx="250" ry="52" fill="#efe6d6"/><ellipse cx="800" cy="1030" rx="214" ry="40" fill="#5d7a78"/><ellipse cx="740" cy="1022" rx="90" ry="10" fill="#cfe0dd" opacity=".6"/>`;
 s+=tree(1040,1010,470,'#6d8063','#8ea07a')+r(960,1000,160,40,'#b06a4c','rx="6"');
 for(let i=0;i<40;i++)s+=`<ellipse cx="${rr(850,1260)}" cy="${rr(1040,1110)}" rx="${rr(14,40)}" ry="${rr(4,9)}" fill="#8a745a" opacity=".3"/>`;
 s+=person(560,960,170,'#33453f');
 return[d,s]}];
S.stair=[1200,1500,()=>{
 let d=g('w',[[0,'#efe7da'],[1,'#cdbda6']],1,1)+g('st',[[0,'#f7f0e4'],[1,'#d9cab4']])+g('ri',[[0,'#a98f73'],[1,'#8b7058']]);
 let s=r(0,0,1200,1500,'url(#w)')+poly([[0,0],[520,0],[1200,980],[1200,1500],[900,1500]],'#fff6e2','opacity=".5" filter="url(#b12)"');
 s+=p('M760 170a120 120 0 0 1 240 0V520H760Z','#b06a4c')+p('M776 172a104 104 0 0 1 208 0V520H776Z','#a9c0bd')+p('M776 420c70-50 130 10 208-30V520H776Z','#6f8569');
 const n=13;let under=[[60,1500]];
 for(let i=0;i<n;i++){const x=60+i*74,y=1420-i*70;s+=poly([[x,y],[x+74,y],[x+74+90,y-46],[x+90,y-46]],'url(#st)')+poly([[x,y],[x,y+70],[x+90,y+24],[x+90,y-46]],'url(#ri)')+r(x,y,75,1500-y,'#c9b79e')+poly([[x,y],[x+74,y],[x+74,y+7],[x,y+7]],'#a08c74','opacity=".5"')}
 s+=poly([[60,1500],[60,1420],[1022,510],[1022,1500]],'#9c8468','opacity=".18"');
 s+=p('M640 1500V1240a130 130 0 0 1 260 0V1500Z','#6b5443')+p('M656 1500V1244a114 114 0 0 1 228 0V1500Z','#e3aa62','opacity=".9"');
 s+=`<path d="M90 1210L1040 312" stroke="#2f3a37" stroke-width="12" stroke-linecap="round"/>`;for(let i=0;i<13;i++)s+=l(104+i*74,1418-i*70,104+i*74,1200-i*70,'#2f3a37',5);
 s+=person(620,800,250,'#33453f')+r(0,1488,1200,12,'#8b7058');
 return[d,s]}];
S.plan=[1600,1200,()=>{
 let d='';const k='#26322f';let s=r(0,0,1600,1200,'#f1ebe0');
 for(let i=0;i<41;i++)s+=l(i*40,0,i*40,1200,'#cfc4b2',1,'opacity=".45"');for(let i=0;i<31;i++)s+=l(0,i*40,1600,i*40,'#cfc4b2',1,'opacity=".45"');
 const W=(x,y,w,h)=>r(x,y,w,h,k);
 s+=r(320,280,960,640,'#fbf7ef')+r(320,280,400,360,'#ead9c0')+r(960,640,320,280,'#dfe4da')+r(720,640,240,280,'#d8e2e0');
 s+=W(320,280,960,18)+W(320,902,240,18)+W(680,902,600,18)+W(320,280,18,640)+W(1262,280,18,150)+W(1262,570,18,350)+W(720,280,12,210)+W(720,580,12,340)+W(320,640,150,12)+W(560,640,300,12)+W(940,640,340,12)+W(960,640,12,140)+W(960,860,12,60);
 s+=`<g fill="none" stroke="${k}" stroke-width="3"><path d="M560 911a120 120 0 0 1 120-120V911"/><path d="M470 646a90 90 0 0 1 90 90V646"/><path d="M726 490a90 90 0 0 0 90 90H726"/><path d="M860 646a80 80 0 0 0 80-80V646"/><path d="M966 780a80 80 0 0 0 80 80H966"/><path d="M1271 430v140M1262 430v140M1280 430v140"/></g>`;
 s+=`<g fill="none" stroke="#7b6a57" stroke-width="3"><rect x="370" y="330" width="230" height="90" rx="14"/><rect x="370" y="330" width="230" height="30"/><rect x="420" y="460" width="130" height="70" rx="6"/><rect x="900" y="380" width="220" height="110" rx="8"/>${[930,1000,1070].map(x=>`<rect x="${x}" y="345" width="40" height="28" rx="6"/><rect x="${x}" y="497" width="40" height="28" rx="6"/>`).join('')}<rect x="1090" y="690" width="140" height="180" rx="8"/><rect x="1100" y="700" width="55" height="40" rx="6"/><rect x="1165" y="700" width="55" height="40" rx="6"/><path d="M750 690h70v110h-70zM860 690a32 40 0 1 0 1 0"/><path d="M350 690h180v50H350z"/><circle cx="380" cy="715" r="13"/><circle cx="420" cy="715" r="13"/></g>`;
 s+=`<g stroke="#b06a4c" stroke-width="2.5" fill="none"><path d="M320 210h960M320 192v36M720 192v36M1280 192v36M230 280v640M212 280h36M212 640h36M212 920h36"/><path d="M160 600H1450" stroke-dasharray="26 10 4 10"/><circle cx="130" cy="600" r="30"/><circle cx="1480" cy="600" r="30"/></g>`;
 s+=`<g fill="none" stroke="#6f8569" stroke-width="3">${[[1400,340,70],[1430,800,90],[180,1050,64]].map(([x,y,q])=>{let o='';for(let i=0;i<14;i++){const a=i/14*6.28;o+=`<path d="M${x} ${y}l${Math.cos(a)*q} ${Math.sin(a)*q}"/>`}return o+`<circle cx="${x}" cy="${y}" r="${q}"/>`}).join('')}</g>`;
 for(let i=0;i<9;i++)s+=r(520+i*36,950+0,30,90,'none','stroke="#7b6a57" stroke-width="2"');
 s+=`<g transform="translate(1390 1080)"><circle r="44" fill="none" stroke="${k}" stroke-width="3"/><path d="M0-60L16 30 0 16-16 30Z" fill="${k}"/></g>`;
 // pencil
 s+=`<g transform="translate(760 1010) rotate(-14)"><rect width="520" height="26" y="6" fill="#1d2624" opacity=".25" filter="url(#b12)"/><rect width="470" height="24" fill="#b9775a"/><rect width="470" height="8" fill="#d39a7d"/><path d="M470 0l54 12-54 12z" fill="#ecd9b8"/><path d="M506 8l18 4-18 4z" fill="#26322f"/><rect x="-30" width="32" height="24" fill="#26322f"/></g>`;
 return[d,s]}];
S.model=[1600,1200,()=>{
 let d=g('bg',[[0,'#d9cfbf'],[1,'#b9ab96']])+g('t',[[0,'#d7b48b'],[1,'#c49b6e']]);let s=r(0,0,1600,1200,'url(#bg)');
 const O=[800,560],U=46;const P=(x,y,z=0)=>[O[0]+(x-y)*U*.87,O[1]+(x+y)*U*.5-z*U];
 const box=(x,y,z,w,dp,h,a,b,c)=>poly([P(x,y+dp,z),P(x+w,y+dp,z),P(x+w,y+dp,z+h),P(x,y+dp,z+h)],b)+poly([P(x+w,y,z),P(x+w,y+dp,z),P(x+w,y+dp,z+h),P(x+w,y,z+h)],c)+poly([P(x,y,z+h),P(x+w,y,z+h),P(x+w,y+dp,z+h),P(x,y+dp,z+h)],a);
 const sh=(x,y,w,dp,h)=>poly([P(x,y+dp),P(x+w,y+dp),P(x+w+h*.9,y+dp-h*.25),P(x+w+h*.9,y-h*.25),P(x+w,y)],'#4a3a2a','opacity=".28" filter="url(#b3)"');
 s+=`<ellipse cx="800" cy="860" rx="720" ry="230" fill="#3a2f24" opacity=".35" filter="url(#b30)"/>`;
 s+=box(-9,-9,-1,18,18,1,'url(#t)','#a67d52','#8b6540');
 for(let i=0;i<5;i++)s+=poly([P(-9,-9+i*.5+0),P(9,-9+i*.9),P(9,-8.9+i*.9),P(-9,-8.9+i*.5)],'#a67d52','opacity=".6"');
 s+=poly([P(-9,1.2),P(9,1.2),P(9,2.8),P(-9,2.8)],'#e6d6ba');s+=poly([P(-2.8,-9),P(-1.2,-9),P(-1.2,9),P(-2.8,9)],'#e6d6ba');
 const w=['#f7f2e8','#dacfbd','#bfb29d'];const B=[[-8,-8,4,3,1.6],[-8,-4,3,4,2.4],[4,-8,4,3.5,2],[-8,4,4.4,4,1.4]];
 for(const b of B){s+=sh(b[0],b[1],b[2],b[3],b[4])+box(b[0],b[1],0,b[2],b[3],b[4],...w)}
 s+=sh(-.2,-6.4,3.2,2.4,3)+box(-.2,-6.4,0,3.2,2.4,3,...w);
 // the proposal in clay
 const q=['#cf8a69','#b06a4c','#8d5239'];s+=sh(.2,-3,6.6,3.4,3.2)+box(.2,-3,0,6.6,3.4,1.5,...q)+box(2.6,-3,1.5,4.2,3.4,1.7,...q)+box(3.4,-2.2,3.2,1.4,1.4,.7,...q);
 for(let i=0;i<6;i++){const a=P(3+i*.62,.4,2.9),b=P(3.35+i*.62,.4,2.9),c=P(3.35+i*.62,.4,1.9),e=P(3+i*.62,.4,1.9);s+=poly([a,b,c,e],'#f3dcb4')}
 s+=sh(4.2,4.2,4,3,1.8)+box(4.2,4.2,0,4,3,1.8,...w);
 for(const[x,y]of[[-.4,.4],[-.4,-1.4],[-.4,3.6],[1.4,3.6],[3,3.6],[1.4,5.4],[1.4,7.2],[-3.5,3.4],[7.8,.4],[8,-2]]){const a=P(x,y),b=P(x,y,1.1);s+=l(...a,...b,'#6b4d31',4)+`<circle cx="${b[0]}" cy="${b[1]}" r="25" fill="#8ea07a"/><circle cx="${b[0]-7}" cy="${b[1]-8}" r="13" fill="#b4c19c"/>`}
 return[d,s]}];
S.frame=[1600,1200,()=>{
 let d=g('sky',[[0,'#b7c6c6'],[.7,'#ecdcc4'],[1,'#f0c999']])+g('e',[[0,'#9a7b5b'],[1,'#6d543c']]);let s=r(0,0,1600,1200,'url(#sky)');
 s+=`<circle cx="330" cy="700" r="80" fill="#fbeccb" opacity=".9"/>`+p('M0 900C300 830 700 880 1000 850S1450 860 1600 830V1200H0Z','#a7a795','opacity=".7"');
 const c='#5a5148',c2='#857868',c3='#b8ab98';
 for(let f=0;f<5;f++){const y=960-f*150;for(let i=0;i<6;i++){const x=440+i*150;if(f===4&&i>3)continue;s+=r(x+26,y-140,16,140,c)+r(x,y-150,24,150,c2)+r(x,y-150,7,150,c3)}
  const w=f>=3?(f===4?500:800):800;s+=poly([[415,y-150],[445,y-172],[445+w,y-172],[415+w,y-150]],c3)+r(415,y-150,w,18,c2)+r(415,y-134,w,5,'#3d362f')}
 s+=r(440,960-150,900,150,'#b06a4c','opacity="0"');
 for(let i=0;i<3;i++)s+=r(466+i*150,832,122,128,'#b9775a')+[0,1,2,3,4,5,6,7].map(k=>l(466+i*150,848+k*15,588+i*150,848+k*15,'#8d5239',2)).join('');
 for(let i=0;i<9;i++)s+=l(425+i*60+0,210+0,425+i*60,188,'#6b4d31',4);for(let i=0;i<4;i++)s+=l(446+i*150,210,446+i*150,150,'#6b4d31',5)+l(456+i*150,210,456+i*150,140,'#6b4d31',5);
 // crane
 s+=`<g stroke="#b5552f" stroke-width="7" fill="none"><path d="M1370 1000V90M1420 1000V90"/>${Array.from({length:20},(_,i)=>`<path d="M1370 ${1000-i*45}L1420 ${955-i*45}" stroke-width="4"/>`).join('')}<path d="M1500 92H640M640 92L1395 30L1500 92M1395 30V92"/>${Array.from({length:18},(_,i)=>`<path d="M${1370-i*40} 92l-20-${Math.max(4,50-i*2.6)}l-20 ${Math.max(4,50-i*2.6)}" stroke-width="3"/>`).join('')}</g>`+r(1466,92,60,54,'#4a433b')+r(1376,96,40,46,'#33453f')+l(860,92,860,330,'#2f2a25',3)+r(790,330,140,14,'#6b4d31')+r(800,344,120,10,'#8d6a48')+l(860,290,795,330,'#2f2a25',2)+l(860,290,925,330,'#2f2a25',2);
 s+=r(0,960,1600,240,'url(#e)')+poly([[0,1010],[700,975],[1600,1030],[1600,1080],[600,1040],[0,1080]],'#c2a782','opacity=".5"');
 for(const[x,y,h,cc]of[[360,1010,120,'#33453f'],[410,1012,116,'#c98a3a'],[1180,1000,112,'#33453f']])s+=person(x,y,h,cc)+`<path d="M${x-h*.1} ${y-h*.94}a${h*.1} ${h*.09} 0 0 1 ${h*.2} 0z" fill="#f0c04a"/>`;
 s+=r(150,985,150,14,'#8d6a48')+r(160,970,150,14,'#a88058')+r(145,955,150,14,'#8d6a48');
 return[d,s]}];
S.library=[1600,1200,()=>{ // public building with fins
 let d=g('sky',[[0,'#a9bdc0'],[1,'#efe3d0']])+g('gl',[[0,'#f6d597'],[1,'#dc9a52']])+g('pl',[[0,'#d7cbb8'],[1,'#a99b86']])+g('fin',[[0,'#f3ece0'],[1,'#b9aa94']],1,0);
 let s=r(0,0,1600,1200,'url(#sky)');for(let i=0;i<4;i++)s+=`<ellipse cx="${rr(100,1500)}" cy="${rr(90,300)}" rx="${rr(180,340)}" ry="${rr(10,24)}" fill="#fff" opacity=".35" filter="url(#b12)"/>`;
 s+=r(0,700,240,220,'#a8b0a5')+r(1400,660,200,260,'#b3b7a9');
 s+=r(180,300,1240,520,'#6b4a36')+r(200,320,1200,480,'url(#gl)');for(const y of[470,630])s+=r(200,y,1200,16,'#8a5a38');
 for(let i=0;i<17;i++){const x=rr(220,1360),y=[470,630,800][i%3];s+=i%2?person(x,y,86,'#6a4128'):r(x,y-70,rr(40,90),70,'#a5683c','opacity=".8"')}
 for(let i=0;i<41;i++){const h=520+Math.sin(i/40*Math.PI)*46;s+=r(180+i*30.6,300-(h-520),13,h,'url(#fin)')+r(193+i*30.6,300-(h-520),6,h,'#4a3324','opacity=".45"')}
 s+=r(150,816,1300,26,'#f1e9dc')+r(150,842,1300,8,'#8b7d69')+r(560,842,480,78,'#3a322b')+r(580,842,440,78,'#e8b06a');for(let i=0;i<7;i++)s+=r(640+i*62,842,5,78,'#3a322b');for(const x of[180,360,1220,1400])s+=r(x,842,22,78,'#d3c5b1');
 s+=r(0,918,1600,282,'url(#pl)');for(let i=-12;i<13;i++)s+=l(800+i*90,918,800+i*260,1200,'#94866f',2,'opacity=".5"');for(const y of[950,1000,1080])s+=l(0,y,1600,y,'#94866f',2,'opacity=".5"');
 s+=poly([[560,920],[1040,920],[1200,1200],[400,1200]],'#f3c37b','opacity=".35" filter="url(#b12)"');
 for(const[x,y,h,c]of[[700,960,96,'#33453f'],[745,962,90,'#8d4f38'],[980,1010,120,'#3a322b'],[420,1080,160,'#2f3a37']])s+=person(x,y,h,c)+`<ellipse cx="${x+h*.4}" cy="${y}" rx="${h*.5}" ry="${h*.04}" fill="#4a3f30" opacity=".4"/>`;
 s+=tree(130,980,340,'#566a55','#73866a')+tree(1490,1000,380,'#4d614e','#6b7f63');
 return[d,s]}];
S.studio=[2000,1250,()=>{ // the long table where the studio works
 let d=g('wall',[[0,'#ece3d5'],[1,'#d8c9b4']])+g('fl',[[0,'#b48c69'],[1,'#7f5a41']])+g('sky',[[0,'#c6d8d7'],[1,'#f3e3c6']])+g('top',[[0,'#d3a679'],[1,'#b98a5d']])+g('cone',[[0,'#ffe3a6',.34],[1,'#ffe3a6',0]]);
 let s=r(0,0,2000,900,'url(#wall)')+r(0,880,2000,370,'url(#fl)');
 for(let i=-16;i<=16;i++)s+=l(1000+i*80,880,1000+i*210,1250,'#5f422f',2,'opacity=".3"');
 // window band with the town outside
 s+=r(90,170,860,470,'#8b7a66')+r(104,184,832,442,'url(#sky)')+`<clipPath id="sw"><rect x="104" y="184" width="832" height="442"/></clipPath><g clip-path="url(#sw)">${p('M104 520C300 450 560 500 936 430V626H104Z','#a9b5a4')}${[[180,120],[290,190],[640,150],[760,230]].map(([x,h],i)=>r(x,626-h,90,h,i%2?'#cbb9a0':'#b9775a','opacity=".85"')).join('')}${tree(480,640,250,'#6d8063','#8ea07a')}${tree(890,650,220,'#5f735c','#7f9173')}</g>`;
 for(const x of[310,520,730])s+=r(x,184,7,442,'#8b7a66');s+=r(76,636,888,16,'#f4ecdf');
 // drawings on the wall
 s+=r(1070,170,820,470,'#cdb999')+r(1070,170,820,8,'#a08c6e');
 const sheet=(x,y,w,h,inner)=>r(x+5,y+7,w,h,'#6b5640','opacity=".28"')+r(x,y,w,h,'#fbf7ef')+`<g transform="translate(${x} ${y})" fill="none" stroke="#33453f" stroke-width="3">${inner}</g>`+`<circle cx="${x+w/2}" cy="${y+10}" r="5" fill="#a65f43"/>`;
 s+=sheet(1110,205,250,180,'<path d="M30 140V60h110v80M140 90h80v50M20 140h210M60 60v80M95 60v80"/>')+sheet(1390,205,150,200,'<path d="M30 170V40h90v130zM30 72h90M30 104h90M30 136h90M75 40v130"/>')+sheet(1570,205,280,170,'<path d="M20 130h240M50 130V80h180v50M40 80h200M80 80v50M110 80v50M140 80v50M170 80v50M200 80v50"/>')+sheet(1110,415,180,190,'<circle cx="90" cy="100" r="52"/><path d="M90 48v104M38 100h104M53 63l74 74M127 63l-74 74"/>')+sheet(1320,435,240,170,'<path d="M30 40h180v100H30zM110 40v60M110 100h100M30 90h45"/>')+r(1600,410,110,80,'#b9775a')+r(1720,410,110,80,'#33453f')+r(1600,500,110,80,'#d9b48a')+r(1720,500,110,80,'#8ea07a');
 // people behind the table
 const sit=(x,c,h,arm=1)=>`<g><path d="M${x-64} 900c-6-110 10-168 64-172s72 62 64 172z" fill="${c}"/><rect x="${x-13}" y="688" width="26" height="48" rx="10" fill="#c99b78"/><ellipse cx="${x}" cy="662" rx="34" ry="40" fill="#c99b78"/><path d="M${x-37} 664c-6-58 80-62 74 0-10-26-54-30-74 0z" fill="${h}"/><path d="M${x+arm*52} 800q${arm*52} 40 ${arm*96} 96" stroke="${c}" stroke-width="32" stroke-linecap="round" fill="none"/></g>`;
 s+=sit(480,'#33453f','#3a2a20')+sit(850,'#a65f43','#2b2320',-1)+sit(1560,'#6d8063','#5b4030',-1);
 s+=`<g transform="translate(1180 0)"><path d="M-70 900c-10-210 14-330 70-334s82 130 70 334z" fill="#46565a"/><rect x="-13" y="520" width="26" height="56" rx="10" fill="#b98663"/><ellipse cx="0" cy="494" rx="34" ry="42" fill="#b98663"/><path d="M-37 496c-8-62 82-66 74 0 6 40-4 60-10 66 2-50-6-84-24-88-20 0-34 4-40 22z" fill="#2b2320"/><path d="M-54 640q-60 120-96 236" stroke="#46565a" stroke-width="32" stroke-linecap="round" fill="none"/></g>`;
 // lamps
 for(const x of[440,1000,1560])s+=poly([[x-70,330],[x+70,330],[x+300,890],[x-300,890]],'url(#cone)')+l(x,0,x,250,'#3a322b',4)+p(`M${x-90} 330a90 82 0 0 1 180 0z`,'#2e3b38')+`<ellipse cx="${x}" cy="331" rx="90" ry="9" fill="#f7d08a"/>`;
 // table
 s+=`<ellipse cx="1000" cy="1190" rx="880" ry="34" fill="#2c1c12" opacity=".35" filter="url(#b12)"/>`+poly([[210,880],[1790,880],[1900,960],[100,960]],'url(#top)')+r(100,960,1800,26,'#8d6238');for(const x of[150,960,1816])s+=r(x,986,34,204,'#5b3d2a');
 // things on it
 const iso=(x,y,w,h,k,a,b,c)=>poly([[x,y],[x+w,y],[x+w,y-h],[x,y-h]],a)+poly([[x+w,y],[x+w+k,y-k*.5],[x+w+k,y-h-k*.5],[x+w,y-h]],b)+poly([[x,y-h],[x+w,y-h],[x+w+k,y-h-k*.5],[x+k,y-h-k*.5]],c);
 s+=poly([[960,946],[1330,946],[1390,892],[1010,892]],'#efe6d8')+iso(1020,934,60,50,26,'#efe7da','#c9bca8','#fbf7ef')+iso(1120,936,92,92,30,'#b9775a','#8d5239','#d39a7d')+iso(1250,932,60,36,26,'#efe7da','#c9bca8','#fbf7ef');
 s+=poly([[300,944],[610,944],[640,896],[350,896]],'#fbf7ef')+`<g stroke="#33453f" stroke-width="3" fill="none"><path d="M360 934l24-28h160l-20 28zM440 934l22-28M380 920h90"/></g>`+poly([[700,936],[900,936],[915,900],[725,900]],'#fbf7ef')+l(735,926,885,926,'#a65f43',3)+l(745,914,870,914,'#a65f43',3);
 s+=r(655,872,30,52,'#33453f','rx="4"')+l(662,874,654,828,'#d9b48a',5)+l(671,874,672,820,'#b9775a',5)+l(679,874,690,832,'#e6d3b3',5)+poly([[1470,944],[1700,944],[1690,900],[1490,900]],'#fbf7ef')+r(1740,888,44,44,'#f4ecdf','rx="6"')+`<path d="M1784 898q22 10 0 26" stroke="#f4ecdf" stroke-width="7" fill="none"/>`;
 return[d,s]}];
S.reading=[1600,1200,()=>{ // the reading room behind the fins
 let d=g('ceil',[[0,'#8a5f41'],[1,'#b98a62']])+g('out',[[0,'#c9dad8'],[1,'#f6e4c1']])+g('fl',[[0,'#caa27a'],[1,'#8f6848']])+g('fin',[[0,'#f0e4d0'],[1,'#b3946f']],1,0);
 let s=r(0,0,1600,1200,'#d9c8ae');
 // window wall
 s+=r(520,210,1080,640,'url(#out)')+`<clipPath id="rw"><rect x="520" y="210" width="1080" height="640"/></clipPath><g clip-path="url(#rw)">${p('M520 700C800 610 1200 690 1600 600V850H520Z','#9aab93')}${tree(760,850,420,'#6d8063','#8ea07a')}${tree(1180,860,470,'#5f735c','#7f9173')}${tree(1500,850,360,'#6d8063','#8ea07a')}</g>`;
 for(let i=0;i<19;i++){const x=528+i*58;s+=r(x,200,17,650,'url(#fin)')+r(x+17,200,7,650,'#5b3d2a','opacity=".45"')}
 s+=poly([[0,0],[1600,0],[1600,210],[520,210]],'url(#ceil)');for(let i=0;i<16;i++)s+=l(520+i*72,210,i*170-560,0,'#5f3f2a',6,'opacity=".45"');
 // floor and stripes of light
 s+=poly([[0,1080],[520,850],[1600,850],[1600,1200],[0,1200]],'url(#fl)');for(let i=0;i<18;i++){const x=552+i*58;s+=poly([[x,850],[x+30,850],[x-250+i*16,1200],[x-330+i*16,1200]],'#ffe9bf','opacity=".42"')}
 s+=r(520,842,1080,12,'#6b4a36');
 // shelves on the left, in perspective
 s+=poly([[0,0],[520,210],[520,850],[0,1080]],'#6b4531');
 for(let row=0;row<6;row++){const yl=t=>{const a=0+t/6*1080,b=210+t/6*640;return[a,b]};const[a1,b1]=yl(row+1);const[a0,b0]=yl(row);s+=poly([[0,a1-12],[520,b1-7],[520,b1],[0,a1]],'#d6a877');
  let x=6;while(x<505){const w=rr(12,26)*(1-x/1100),k=x/520,bot=(a1-12)*(1-k)+(b1-7)*k,top=a0*(1-k)+b0*k,h=(bot-top)*rr(.55,.84);if(R()>.12)s+=poly([[x,bot],[x+w,bot-w*.42],[x+w,bot-h-w*.42],[x,bot-h]],['#33453f','#b9775a','#e6d3b3','#8ea07a','#46565a','#d9b48a'][Math.floor(R()*6)]);x+=w+1.5}}
 for(const x of[0,190,345,510]){const k=x/520;s+=poly([[x,210*k],[x+10,210*k+4],[x+10,1080-230*k-4],[x,1080-230*k]],'#8a5a3b')}
 // tables and readers
 const read=(x,y,c,h)=>`<g transform="translate(${x} ${y})"><path d="M-46 0c-4-84 6-124 46-128s52 44 46 128z" fill="${c}"/><rect x="-9" y="-156" width="18" height="36" rx="8" fill="#c99b78"/><ellipse cx="0" cy="-172" rx="25" ry="29" fill="#c99b78"/><path d="M-27-172c-4-42 58-44 54 0-10-18-40-20-54 0z" fill="${h}"/></g>`;
 const table=(x,y,w)=>poly([[x,y],[x+w,y],[x+w+50,y+44],[x-50,y+44]],'#8a5a3b')+r(x-50,y+44,w+100,16,'#5b3d2a')+r(x-26,y+60,18,120,'#4a3021')+r(x+w+8,y+60,18,120,'#4a3021');
 const lamp=(x,y)=>r(x-3,y-70,6,72,'#2e3b38')+p(`M${x-34} ${y-64}a34 30 0 0 1 68 0z`,'#33453f')+`<ellipse cx="${x}" cy="${y-63}" rx="34" ry="4" fill="#f7d08a"/><ellipse cx="${x}" cy="${y+4}" rx="60" ry="9" fill="#ffe3a6" opacity=".6"/>`;
 const book=(x,y)=>poly([[x-32,y+14],[x,y+20],[x+32,y+14],[x+26,y],[x,y+5],[x-26,y]],'#fbf7ef');
 s+=read(900,930,'#46565a','#2b2320')+read(1240,930,'#a65f43','#4b3325')+table(780,920,600)+book(900,930)+book(1240,930)+lamp(1070,936);
 s+=read(1010,1100,'#33453f','#3a2a20')+read(1420,1100,'#d9b48a','#2b2320')+table(840,1080,740)+book(1010,1096)+book(1420,1096)+lamp(1215,1100)+person(660,960,230,'#3a322b');
 return[d,s]}];
S.fins=[1200,1500,()=>{ // looking up along the timber fins
 let d=g('sky',[[0,'#9db6ba'],[1,'#efe0c8']])+g('lit',[[0,'#f8edd9'],[1,'#d8b98e']])+g('dark',[[0,'#8c6646'],[1,'#5a3d2a']])+g('gl',[[0,'#b7c8c5'],[1,'#f0b566']]);
 let s=r(0,0,1200,1500,'url(#sky)')+`<ellipse cx="260" cy="220" rx="300" ry="26" fill="#fff" opacity=".4" filter="url(#b12)"/>`;
 const top=x=>120+(1200-x)*.36,V=[-500,0];
 s+=poly([[330,top(330)+40],[1200,top(1200)+40],[1200,1500],[300,1500]],'url(#gl)');
 for(let k=0;k<5;k++){const a=520+k*230,b=250+k*300;s+=poly([[322,a],[1200,b],[1200,b+44],[322,a+30]],'#6b4531')}
 for(let i=0;i<11;i++){const t=i/10,x=300+Math.pow(t,1.35)*830,w=16+t*46,dp=22+t*62,y=top(x)-20;
  s+=poly([[x+w,y],[x+w+dp,y+dp*.5],[x+w+dp*.7,1500],[x+w-34*(1-t),1500]],'url(#dark)')+poly([[x,y],[x+w,y],[x+w-34*(1-t),1500],[x-34*(1-t),1500]],'url(#lit)');
  for(let j=0;j<4;j++)s+=l(x+w*(.2+j*.2),y+6,x+w*(.2+j*.2)-34*(1-t),1500,'#b08a5e',1.4,'opacity=".45"');
  for(const f of[.3,.62,.9])s+=`<circle cx="${x+w/2-34*(1-t)*f}" cy="${y+(1500-y)*f}" r="${3+t*4}" fill="#5a3d2a"/>`}
 s+=poly([[250,top(250)-40],[1200,top(1200)-60],[1200,top(1200)-4],[250,top(250)]],'#f4ecdf')+poly([[250,top(250)],[1200,top(1200)-4],[1200,top(1200)+18],[250,top(250)+12]],'#8b7d69');
 s+=tree(130,1500,520,'#566a55','#73866a');
 return[d,s]}];
S.section=[2000,1000,()=>{ // a cut through the library
 const k='#26322f',c='#b06a4c';let s=r(0,0,2000,1000,'#f1ebe0');
 for(let i=0;i<51;i++)s+=l(i*40,0,i*40,1000,'#cfc4b2',1,'opacity=".4"');for(let i=0;i<26;i++)s+=l(0,i*40,2000,i*40,'#cfc4b2',1,'opacity=".4"');
 // ground
 s+=p('M0 800H560V880H1440V800H2000V1000H0Z','#d9c9ae')+p('M0 800H560V880H1440V800H2000','none',`stroke="${k}" stroke-width="9"`);for(let i=0;i<66;i++){const x=i*31;s+=l(x,x>540&&x<1430?920:840,x-24,x>540&&x<1430?944:864,'#a08c6e',2)}
 // rooms
 s+=r(560,300,880,500,'#fbf7ef')+r(560,300,560,160,'#f4dfb8')+r(560,630,880,170,'#ead9c0')+r(1120,300,320,330,'#dfe4da');
 const W=(x,y,w,h)=>r(x,y,w,h,k);
 s+=W(520,284,960,18)+W(560,460,560,14)+W(560,630,560,14)+W(1120,630,320,14)+W(560,800,880,16)+W(560,800,16,96)+W(1424,800,16,96)+W(1112,300,12,160)+W(1112,474,12,60)+W(1424,300,16,500)+W(560,300,8,500);
 s+=poly([[900,284],[1000,220],[1010,220],[1010,284]],'none',`stroke="${k}" stroke-width="6"`);
 // fins on the west side, sun and air
 s+=r(496,300,30,488,'#d9a07f')+r(496,300,30,488,'none',`stroke="${c}" stroke-width="4"`);for(const y of[320,464,634,776])s+=r(526,y,36,7,c);
 s+=`<g stroke="#d99a4a" stroke-width="3" fill="none"><circle cx="190" cy="170" r="54" fill="#f4dfb8"/>${Array.from({length:12},(_,i)=>{const a=i*.5236;return`<path d="M${190+Math.cos(a)*70} ${170+Math.sin(a)*70}L${190+Math.cos(a)*92} ${170+Math.sin(a)*92}"/>`}).join('')}<path d="M260 210L500 330M250 230L500 410M240 246L500 500" stroke-dasharray="18 10"/><path d="M1000 60L960 280M1060 60L1020 280" stroke-dasharray="18 10"/></g>`;
 s+=`<g stroke="#5f8a8c" stroke-width="4" fill="none"><path d="M700 760C860 740 1060 760 1250 700S1260 520 1240 420 1100 330 980 250"/><path d="M640 600C780 570 960 610 1080 560M640 420C760 390 860 410 950 330"/><path d="M968 262l12-14 12 16" /></g>`;
 // stair and people
 let st='M1150 800';for(let i=0;i<10;i++)st+='v-17h20';s+=`<path d="${st}" fill="none" stroke="${k}" stroke-width="5"/>`+l(1150,740,1350,570,k,4);
 for(const[x,y,h]of[[640,460,92],[690,460,86],[860,630,92],[1000,630,88],[700,800,94],[930,800,92],[980,800,60],[1390,630,92],[360,800,94],[1600,800,94],[1640,800,88]])s+=person(x,y,h,'#46565a');
 const shelf=(x,y,n)=>{let o='';for(let i=0;i<n;i++)o+=r(x+i*46,y-104,38,104,'none',`stroke="${k}" stroke-width="3"`)+[26,52,78].map(q=>l(x+i*46,y-q,x+i*46+38,y-q,k,2)).join('');return o};s+=shelf(760,460,4)+shelf(600,630,4)+shelf(1180,630,3)+r(760,770,120,8,k)+r(780,778,6,22,k)+r(856,778,6,22,k);
 s+=`<g fill="none" stroke="#6f8569" stroke-width="3">${[[250,800,110],[1720,800,130],[1880,800,96]].map(([x,y,q])=>`<path d="M${x} ${y}V${y-q*1.5}M${x} ${y-q}l${q*.4} ${-q*.5}M${x} ${y-q*.8}l${-q*.4} ${-q*.5}"/><circle cx="${x}" cy="${y-q*1.9}" r="${q}"/><circle cx="${x+q*.3}" cy="${y-q*2.1}" r="${q*.45}"/>`).join('')}</g>`;
 // dimensions
 s+=`<g stroke="${c}" stroke-width="2.5" fill="none"><path d="M1540 292v508M1524 292h32M1524 460h32M1524 637h32M1524 800h32M560 946h880M560 930v32M1120 930v32M1440 930v32"/></g>`;
 return['',s]}];
// The library is quiet: every picture is brought down to ink, stone and paper,
// with a trace of the colours it was drawn in. Runs in the page.
const quiet=async([src,keep])=>{const im=new Image();im.src=src;await im.decode();const cv=document.createElement('canvas');cv.width=im.width;cv.height=im.height;const q=cv.getContext('2d');q.drawImage(im,0,0);
 const d=q.getImageData(0,0,im.width,im.height),a=d.data,lo=[25.5,26.8,28],mid=[153,149,144],hi=[250,248,245];
 for(let i=0;i<a.length;i+=4){const y=a[i]*.2126+a[i+1]*.7152+a[i+2]*.0722,t=.06+y/255*.94;for(let k=0;k<3;k++){const b=t<.5?lo[k]+(mid[k]-lo[k])*t*2:mid[k]+(hi[k]-mid[k])*(t-.5)*2;a[i+k]=b+(a[i+k]-y)*keep}}
 q.putImageData(d,0,0);return cv.toDataURL('image/png')};
const tone=async(p,buf,keep=.09)=>Buffer.from((await p.evaluate(quiet,['data:image/png;base64,'+buf.toString('base64'),keep])).split(',')[1],'base64');
(async()=>{const only=process.argv.slice(2);const b=await chromium.launch();for(const[n,[w,h,f]]of Object.entries(S)){if(only.length&&!only.includes(n))continue;seed=n.length*991+n.charCodeAt(0);
 const[d,s]=f();const svg=`<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}"><defs>${d}${[3,12,30].map(k=>`<filter id="b${k}" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="${k}"/></filter>`).join('')}<linearGradient id="vf" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".12"/><stop offset="1" stop-color="#000" stop-opacity=".22"/></linearGradient><filter id="gr"><feTurbulence type="fractalNoise" baseFrequency=".8" numOctaves="2" seed="4"/><feColorMatrix values="0 0 0 0 .5  0 0 0 0 .45  0 0 0 0 .38  0 0 0 .55 -.12"/></filter></defs>${s}<rect width="${w}" height="${h}" filter="url(#gr)" opacity=".28"/></svg>`;
 const p=await b.newPage({viewport:{width:w,height:h}});await p.setContent(`<style>body{margin:0}</style>${svg}`);fs.writeFileSync(n+'.png',await tone(p,await p.screenshot()));await p.close()}await b.close()})()

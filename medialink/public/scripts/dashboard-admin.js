'use strict';
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;
    const orange = '#f58220', charcoal = '#2b2f36', grey = '#b0b5bc';
    Chart.defaults.font.family = 'Inter, Arial, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#777777';
    const bar = document.getElementById('dashboard-emprunts');
    if (bar) {
        const rows = JSON.parse(bar.dataset.values);
        const format = new Intl.DateTimeFormat('fr-FR', {month:'short'});
        new Chart(bar, {type:'bar',data:{labels:rows.map(r => format.format(new Date(r.mois+'-15T12:00:00'))),datasets:[{label:'Emprunts',data:rows.map(r=>r.nombre),backgroundColor:orange,borderRadius:2,maxBarThickness:46}]},options:{animation:{duration:matchMedia('(prefers-reduced-motion: reduce)').matches?0:180},responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{display:false},border:{display:false}},y:{beginAtZero:true,border:{display:false},grid:{color:'#eef0f2'},ticks:{precision:0}}}}});
    }
    const doughnut = document.getElementById('dashboard-catalogue');
    if (doughnut) {
        const rows = JSON.parse(doughnut.dataset.values);
        const total = rows.reduce((s,r)=>s+r.nombre,0);
        new Chart(doughnut, {type:'doughnut',data:{labels:rows.map(r=>r.label),datasets:[{data:rows.map(r=>r.nombre),backgroundColor:[orange,charcoal,grey],borderWidth:3,borderColor:'#ffffff',hoverOffset:3}]},options:{animation:{duration:matchMedia('(prefers-reduced-motion: reduce)').matches?0:180},responsive:true,maintainAspectRatio:false,cutout:'74%',plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>c.label+' : '+c.raw+' ('+(total?100*c.raw/total:0).toLocaleString('fr-FR',{maximumFractionDigits:1})+' %)'}}}},plugins:[{id:'totalCatalogue',afterDraw(chart){const {ctx,chartArea:a}=chart;if(!a)return;const x=(a.left+a.right)/2,y=(a.top+a.bottom)/2;ctx.save();ctx.textAlign='center';ctx.fillStyle=charcoal;ctx.font='600 29px Inter, Arial';ctx.fillText(total.toLocaleString('fr-FR'),x,y+2);ctx.fillStyle='#777777';ctx.font='12px Inter, Arial';ctx.fillText('œuvres',x,y+23);ctx.restore();}}]});
    }
});
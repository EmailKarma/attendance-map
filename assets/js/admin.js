(function($){
  if (typeof AttendanceAdmin === 'undefined') { console.error('AttendanceAdmin not defined'); return; }
  const mount = $('#attendance-admin-app');
  const state = { rows: Array.isArray(AttendanceAdmin.list) ? AttendanceAdmin.list : [], editing: null };
  const countries = Array.isArray(AttendanceAdmin.countries) ? AttendanceAdmin.countries : [];

  function el(tag, attrs, children){
    const e = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(k => {
        if (k === 'class') e.className = attrs[k];
        else if (k === 'text') e.textContent = attrs[k];
        else e.setAttribute(k, attrs[k]);
      });
    }
    (children || []).forEach(c => {
      if (c == null) return;
      if (typeof c === 'string') e.appendChild(document.createTextNode(c));
      else e.appendChild(c);
    });
    return e;
  }

  function renderForm(container){
    const form = el('form', { id: 'attendance-form' }, []);

    // Country select
    const countryWrap = el('p', null, []);
    countryWrap.appendChild(el('label', { text: 'Country' }));
    const sel = el('select', { id:'country_select' }, []);
    countries.sort((a,b)=> String(a.name).localeCompare(String(b.name)));
    countries.forEach(c => {
      const opt = el('option', { value: c.code }, [c.name]);
      if (state.editing && state.editing.country_code === c.code) opt.selected = true;
      sel.appendChild(opt);
    });
    countryWrap.appendChild(sel);
    form.appendChild(countryWrap);

    // Hidden fields for code + name
    const hiddenCode = el('input', { type:'hidden', name:'country_code', value: state.editing ? state.editing.country_code : '' });
    const hiddenName = el('input', { type:'hidden', name:'country_name', value: state.editing ? state.editing.country_name : '' });
    form.appendChild(hiddenCode);
    form.appendChild(hiddenName);

    function syncHidden(){
      const code = sel.value;
      const obj = countries.find(x => x.code === code);
      hiddenCode.value = code;
      hiddenName.value = obj ? obj.name : '';
    }
    sel.addEventListener('change', syncHidden);
    syncHidden();

    // Date
    const pDate = el('p', null, []);
    pDate.appendChild(el('label', { text: 'Date Updated (YYYY-MM-DD)' }));
    pDate.appendChild(el('input', { name:'date_updated', type:'date', required:'required', value: state.editing ? state.editing.date_updated : '' }));
    form.appendChild(pDate);

    // Attendees
    const pAtt = el('p', null, []);
    pAtt.appendChild(el('label', { text: 'Attendees' }));
    pAtt.appendChild(el('input', { name:'attendees', type:'number', min:'0', required:'required', value: state.editing ? String(state.editing.attendees) : '0' }));
    form.appendChild(pAtt);

    // Hidden id
    form.appendChild(el('input', { type:'hidden', name:'id', value: state.editing ? String(state.editing.id) : '' }));

    const pBtns = el('p', null, []);
    pBtns.appendChild(el('button', { class:'button button-primary', type:'submit' }, [state.editing ? 'Update' : 'Add']));
    if (state.editing) {
      const cancel = el('button', { class:'button', type:'button' }, ['Cancel']);
      cancel.addEventListener('click', function(){ state.editing = null; render(); });
      pBtns.appendChild(cancel);
    }
    form.appendChild(pBtns);

    form.addEventListener('submit', function(e){
      e.preventDefault();
      const fd = new FormData(form);
      fd.append('action', 'attendance_save');
      fd.append('nonce', AttendanceAdmin.nonce);
      fetch(AttendanceAdmin.ajaxUrl, { method:'POST', body: fd })
        .then(r=>r.json()).then(json=>{
          if(!json.success){ alert(json.data || 'Error'); return; }
          const id = Number(json.data.id);
          const data = Object.fromEntries(new FormData(form));
          data.id = id;
          const idx = state.rows.findIndex(r => Number(r.id) === id);
          if (idx >= 0) state.rows[idx] = data;
          else state.rows.unshift(data);
          state.editing = null;
          render();
        }).catch(err => { console.error(err); alert('Network error'); });
    });

    container.appendChild(form);
  }

  function renderTable(container){
    const table = el('table', { class:'widefat fixed striped' }, []);
    const thead = el('thead', null, []);
    const trh = el('tr', null, []);
    ['ID','Code','Country','Date','Attendees','Actions'].forEach(h => trh.appendChild(el('th', { text: h })));
    thead.appendChild(trh);
    table.appendChild(thead);

    const tbody = el('tbody', null, []);
    if (!state.rows.length) {
      const tr = el('tr', null, []);
      const td = el('td', { colspan:'6', text:'No entries yet.' });
      tr.appendChild(td);
      tbody.appendChild(tr);
    } else {
      state.rows.forEach(r => {
        const tr = el('tr', { 'data-id': String(r.id) }, []);
        tr.appendChild(el('td', { text: String(r.id||'') }));
        tr.appendChild(el('td', { text: String(r.country_code||'') }));
        tr.appendChild(el('td', { text: String(r.country_name||'') }));
        tr.appendChild(el('td', { text: String(r.date_updated||'') }));
        tr.appendChild(el('td', { text: String(r.attendees||'') }));
        const tdAct = el('td', null, []);
        const btnE = el('button', { class:'button', type:'button' }, ['Edit']);
        btnE.addEventListener('click', function(){
          state.editing = r;
          render();
        });
        const btnD = el('button', { class:'button button-link-delete', type:'button' }, ['Delete']);
        btnD.addEventListener('click', function(){
          if (!confirm('Delete this row?')) return;
          const fd = new FormData();
          fd.append('action', 'attendance_delete');
          fd.append('nonce', AttendanceAdmin.nonce);
          fd.append('id', String(r.id));
          fetch(AttendanceAdmin.ajaxUrl, { method:'POST', body: fd })
            .then(rr=>rr.json()).then(json=>{
              if(!json.success){ alert(json.data || 'Error'); return; }
              state.rows = state.rows.filter(x => String(x.id) !== String(r.id));
              render();
            }).catch(err => { console.error(err); alert('Network error'); });
        });
        tdAct.appendChild(btnE);
        tdAct.appendChild(btnD);
        tr.appendChild(tdAct);
        tbody.appendChild(tr);
      });
    }
    table.appendChild(tbody);
    container.appendChild(table);
  }

  function renderCountriesManager(container){
    const h2 = el('h2', { text:'Countries Manager' });
    container.appendChild(h2);
    const p = el('p', { class:'description', text:'Edit the list below (JSON array like [{"code":"CA","name":"Canada"}]).' });
    container.appendChild(p);
    const ta = el('textarea', { id:'countries_json', style:'width:100%;height:180px;' }, []);
    try { ta.value = JSON.stringify(countries, null, 2); } catch(e){ ta.value = '[]'; }
    container.appendChild(ta);
    const btn = el('button', { class:'button', id:'save_countries', type:'button' }, ['Save Countries List']);
    btn.addEventListener('click', function(){
      let raw = ta.value;
      let data;
      try { data = JSON.parse(raw); } catch(e){ alert('Invalid JSON'); return; }
      const fd = new FormData();
      fd.append('action', AttendanceAdmin.saveCountriesAction);
      fd.append('nonce', AttendanceAdmin.nonce);
      fd.append('countries', JSON.stringify(data));
      fetch(AttendanceAdmin.ajaxUrl, { method:'POST', body: fd })
        .then(r=>r.json()).then(json=>{
          if(!json.success){ alert(json.data || 'Error saving countries'); return; }
          alert('Saved '+json.data.count+' countries. Reloading...');
          location.reload();
        }).catch(err => { console.error(err); alert('Network error'); });
    });
    container.appendChild(btn);
  }

  function render(){
    mount.empty();
    const grid = el('div', { class:'attendance-admin-grid' }, []);
    const left = el('div', null, []);
    const right = el('div', null, []);
    renderForm(left);
    renderTable(right);
    grid.appendChild(left);
    grid.appendChild(right);
    mount.append(grid);

    // Countries manager below
    const cmWrap = el('div', null, []);
    renderCountriesManager(cmWrap);
    mount.append(cmWrap);
  }

  $(document).ready(render);
})(jQuery);

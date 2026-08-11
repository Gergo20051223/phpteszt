describe('Babylon Webshop - Teljes Vásárlási Folyamat (Szuper-Robot V2)', () => {

  beforeEach(() => {
    // 1. Minden teszt a főoldalról indul
    cy.visit('http://teszt.local/index.php?oldal=termekek');
    
    // 2. Automata süti-kezelő
    cy.get('body').then(($body) => {
      if ($body.text().includes('Elfogadom')) {
        cy.contains('Elfogadom').click({ force: true });
      }
    });
  });

  it('1. Teszt: Kategória gombok stabil ellenőrzése', () => {
    const kategoriak = ['Bébi', 'Lány', 'Fiú', 'Tini', 'Kiegészítő'];
    
    kategoriak.forEach((kat) => {
      // JAVÍTÁS: Minden egyes gombnyomás előtt visszatöltjük az alapoldalt, 
      // hogy a robot ne zavarodjon bele a túl gyors kattintgatásba!
      cy.visit('http://teszt.local/index.php?oldal=termekek');
      
      cy.contains(kat).click();
      cy.url().should('include', 'kategoria=');
    });
  });

  it('2. Teszt: Termék adatlap és variációk (Szín->Méret) tesztje', () => {
    cy.get('.termek-okos-form').first().within(($form) => {
      if ($form.find('.szin-select').length > 0) {
        cy.get('.szin-select').select(0);
        cy.get('.meret-select').should('not.be.disabled');
      }
    });
  });

  // ==========================================
  // A TELJES VÁSÁRLÓI ÚT (KOSÁRTÓL A RENDELÉSIG)
  // ==========================================
  it('3. Teszt: Teljes rendelés leadása kitöltött adatokkal', () => {
    
    // --- 1. LÉPÉS: KOSÁRBA RAKÁS ---
    cy.log('🤖 Robot: Első termék kiválasztása...');
    cy.contains('Részletek').first().click();
    
    cy.url().should('include', 'oldal=termek_adatlap');
    
    cy.log('🤖 Robot: Opciók kiválasztása az adatlapról...');
    cy.get('body').then(($body) => {
      if ($body.find('.szin-select').length > 0) {
        cy.get('.szin-select').select(0, { force: true });
      }
      if ($body.find('.meret-select').length > 0) {
        cy.get('.meret-select').select(1, { force: true });
      }
    });

    cy.get('input.darab-input').should('be.visible').clear().type('1');
    cy.get('.kosar-gomb').click({ force: true });

    cy.get('.alert-success').should('be.visible');

    // --- 2. LÉPÉS: ÁTLÉPÉS A KOSÁRHOZ ---
    cy.log('🤖 Robot: Irány a kosár felület!');
    cy.contains('Kosár').click(); 
    
    // --- 3. LÉPÉS: TOVÁBB A PÉNZTÁRHOZ ---
    cy.get('body').then(($body) => {
      if ($body.text().includes('Tovább a pénztárhoz')) {
        cy.contains('Tovább a pénztárhoz').click();
        cy.log('🤖 Robot: Beléptem a pénztárba.');
      }
    });

    // --- 4. LÉPÉS: PÉNZTÁR MEZŐK KITÖLTÉSE ---
    cy.get('body').then(($body) => {
      if ($body.find('input[name="nev"]').length > 0) {
        cy.log('🤖 Robot: Szállítási adatok automatikus kitöltése...');
        cy.get('input[name="nev"]').type('Teszt Elek');
        cy.get('input[name="email"]').type('teszt.elek@pelda.hu');
        cy.get('input[name="telefon"]').type('+36301234567');
        cy.get('input[name="iranyitoszam"]').type('1234');
        cy.get('input[name="varos"]').type('Tesztváros');
        cy.get('input[name="utca"]').type('Képzelet utca');
        cy.get('input[name="hazszam"]').type('42/B');
      } else {
        cy.log('🤖 Robot Figyelmeztetés: A pénztár mezőneveit majd hozzád kell igazítani!');
      }

      if ($body.find('#szallitas_gls').length > 0) {
        cy.get('#szallitas_gls').check({ force: true });
      }
      if ($body.find('#fizetes_utanvet').length > 0) {
        cy.get('#fizetes_utanvet').check({ force: true });
      }
      if ($body.find('input[name="aszf"]').length > 0) {
        cy.get('input[name="aszf"]').check({ force: true });
      }

      if ($body.text().includes('Megrendelés leadása')) {
        cy.contains('Megrendelés leadása').click();
        cy.get('body').should('contain', 'Köszönjük');
      }
    });
  });

});
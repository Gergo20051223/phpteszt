describe('Babylon Webshop - Teljes Körű Szuper-Robot Teszt', () => {

  beforeEach(() => {
    // 1. Megnyitjuk a főoldalt
    cy.visit('http://teszt.local/index.php?oldal=termekek');
    
    // 2. Automata süti-kezelő
    cy.get('body').then(($body) => {
      if ($body.text().includes('Elfogadom')) {
        cy.contains('Elfogadom').click({ force: true });
      }
    });
  });

  it('1. Teszt: Kategória gombok működése (Ékezet-biztos)', () => {
    const kategoriak = ['Bébi', 'Lány', 'Fiú', 'Tini', 'Kiegészítő'];
    
    kategoriak.forEach((kat) => {
      cy.contains(kat).click();
      // decodeURI kezeli az ékezetes URL-eket, így nem akad el a robot
      cy.url().then((url) => {
        const decodedUrl = decodeURI(url);
        expect(decodedUrl).to.include(`kategoria=${kat}`);
      });
    });
  });

  it('2. Teszt: Intelligens Akció-figyelő', () => {
    cy.get('body').then(($body) => {
      if ($body.text().includes('Akciós')) {
        cy.contains('Akciós').click();
        cy.get('.text-danger').should('exist');
      } else {
        cy.log('Robot: Nincs éles akció.');
      }
    });
  });

  it('3. Teszt: Mátrix (Szín->Méret) függőség', () => {
    cy.get('.termek-okos-form').first().within(($form) => {
      if ($form.find('.szin-select').length > 0) {
        cy.get('.szin-select').select(0);
        cy.get('.meret-select').should('not.be.disabled');
      }
    });
  });

  it('4. Teszt: Termék adatlap, galéria és komplex vásárlási folyamat', () => {
    // Részletek gomb
    cy.contains('Részletek').first().click();
    cy.url().should('include', 'oldal=termek_adatlap');

    // Galéria teszt
    cy.get('body').then(($body) => {
      if ($body.find('.thumb-link').length > 0) {
        cy.get('.thumb-link').first().click();
        cy.get('#mainImage').should('be.visible');
      }
    });

    // Kosárba rakás folyamata - JAVÍTOTT SZELEKTOROKKAL
    cy.get('.termek-okos-form').within(($form) => {
      if ($form.find('.szin-select').length > 0) {
        cy.get('.szin-select').select(0, { force: true });
      }
      cy.get('.meret-select').select(1, { force: true });
      
      // Pontos hivatkozás az inputra
      cy.get('input.darab-input')
        .should('be.visible')
        .clear()
        .type('2');
      
      cy.get('.kosar-gomb').click({ force: true });
    });

    // Végső ellenőrzés
    cy.url().should('include', 'oldal=termekek');
    cy.get('.alert-success').should('be.visible');
  });

  it('5. Teszt: Biztonsági teszt (Nem létező termék)', () => {
    cy.visit('http://teszt.local/index.php?oldal=termek_adatlap&id=999999');
    cy.get('.alert-warning').should('be.visible').and('contain', 'A termék nem található.');
  });

  it('6. Teszt: JavaScript mátrix adat betöltése', () => {
    cy.get('.matrix-data').should('exist');
  });

});
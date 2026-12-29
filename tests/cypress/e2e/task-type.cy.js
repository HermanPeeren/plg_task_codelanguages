/**
 * The Task Scheduler offers the task type, and its form has every parameter with a safe default.
 */
describe('The code languages task type', () => {
  beforeEach(() => {
    cy.loginToAdmin();
  });

  it('is offered when creating a new task', () => {
    cy.visit('/administrator/index.php?option=com_scheduler&view=select');

    cy.contains('Articles - Set the languages of code blocks').should('be.visible');
  });

  it('lists only, unless somebody chooses otherwise', () => {
    cy.visit('/administrator/index.php?option=com_scheduler&task=task.add&type=codelanguages.label');

    cy.get('#jform_params_dry_run1').should('be.checked');
    cy.get('#jform_params_corrections').should('have.value', '');
    cy.get('#jform_params_time_budget').should('have.value', '20');
    cy.get('#toolbar-cancel button, button.button-cancel').first().click();
  });
});

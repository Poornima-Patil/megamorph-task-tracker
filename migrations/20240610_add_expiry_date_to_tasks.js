'use strict';

module.exports = {
  up: async (queryInterface, Sequelize) => {
    // Add expiry_date column to tasks table
    await queryInterface.addColumn('tasks', 'expiry_date', {
      type: Sequelize.DATE,
      allowNull: true,
      comment: 'The date when the task expires'
    });
  },

  down: async (queryInterface, Sequelize) => {
    // Remove expiry_date column from tasks table
    await queryInterface.removeColumn('tasks', 'expiry_date');
  }
};


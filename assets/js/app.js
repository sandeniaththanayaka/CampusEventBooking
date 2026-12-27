(function () {
  const app = angular.module('campusBloomApp', []);
  app.controller('EventSearchController', function ($scope) {
    $scope.searchText = '';
    $scope.category = 'All';
    $scope.matches = function (event) {
      const text = ($scope.searchText || '').toLowerCase();
      const matchesText = !text || (event.title + ' ' + event.description + ' ' + event.venue).toLowerCase().includes(text);
      const matchesCategory = $scope.category === 'All' || event.category === $scope.category;
      return matchesText && matchesCategory;
    };
  });
})();

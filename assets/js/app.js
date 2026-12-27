
(function () {

    // Create AngularJS application.
    const app = angular.module('campusBloomApp', []);

    // Create event search controller.
    app.controller('EventSearchController', ['$scope', function ($scope) {

        $scope.searchText = '';

        $scope.category = 'All';

        const data = JSON.parse(
            document.getElementById('eventData').textContent
        );

        $scope.events = data.events;

        $scope.categories = ['All'].concat(
            data.categories.filter(function (category) {
                return category !== 'All';
            })
        );

        // Search and category filtering.
        $scope.matches = function (index) {

            const event = $scope.events[index];

            if (!event) {
                return false;
            }

            const text = (
                $scope.searchText || ''
            ).toLowerCase().trim();

            const eventText = [

                event.title,

                event.description,

                event.venue

            ].join(' ').toLowerCase();

            const matchesText =

                !text || eventText.includes(text);

            const matchesCategory =

                $scope.category === 'All' ||

                event.category === $scope.category;

            return matchesText && matchesCategory;

        };

        // Count matching events.
        $scope.resultCount = function () {

            return $scope.events.filter(
                function (event, index) {
                    return $scope.matches(index);
                }
            ).length;

        };

        // Clear all filters.
        $scope.clearFilters = function () {

            $scope.searchText = '';

            $scope.category = 'All';

        };

    }]);

})();

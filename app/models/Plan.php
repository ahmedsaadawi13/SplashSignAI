// FILE: /app/models/Plan.php
<?php

require_once __DIR__ . '/../core/Model.php';

class Plan extends Model {
    protected $table = 'plans';

    public function getActivePlans() {
        return $this->where('1=1 ORDER BY price ASC');
    }

    public function findById($id) {
        return $this->find($id);
    }

    public function getFeatures($planId) {
        $plan = $this->find($planId);
        if ($plan && $plan['features_json']) {
            return json_decode($plan['features_json'], true);
        }
        return [];
    }

    public function hasFeature($planId, $feature) {
        $features = $this->getFeatures($planId);
        return in_array($feature, $features);
    }
}

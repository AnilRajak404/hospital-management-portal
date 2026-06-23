<?php

namespace App\Rules;

use App\Models\Patient;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\DB;

class UniqueEmailPatientUpdate implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct($id, $patient_id)
    {
        $this->id = $id;
        $this->patient_id = $patient_id;
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        $relations = Patient::where("relation_id", $this->patient_id)->pluck(
            "user_id"
        );
        return DB::table("users")
            ->where("tenant_id", getLoggedInUser()->tenant_id)
            ->where("id", "!=", $this->id)
            ->whereNotIn("id", $relations)
            ->where("email", $value)

            ->doesntExist();
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return "The email has already been taken for active users";
    }
}

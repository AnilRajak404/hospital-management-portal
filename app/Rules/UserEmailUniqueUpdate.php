<?php

namespace App\Rules;

use DB;
use Illuminate\Contracts\Validation\Rule;

class UserEmailUniqueUpdate implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct($id)
    {
        //

        $this->id = $id;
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
        return DB::table("users")
            ->where("tenant_id", getLoggedInUser()->tenant_id)
            ->where("id", "!=", $this->id)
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
        return "This Email Already Taken";
    }
}

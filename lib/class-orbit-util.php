<?php

class ORBIT_UTIL extends ORBIT_BASE{

  /*
  * USED BETWEEN ORBIT SEARCH & ORBIT QUERY
  * TO PASS PARAMETERS OF THE SHORTCODE
  */
  function paramsToString( $params ){

    $data = array(
      'tax'   => array(),
      'date'  => array()
    );

    if( is_array ( $params ) && ( count( $params ) >= 1 ) ){

			
      /* USER VALUES FROM GET PARAMETERS */
      foreach( $params as $slug => $value ){

				/* DIFFERENTIATING FIELD TYPE AND VALUE */
        $slug_arr = explode( '_', $slug, 2 );

        if( 'tax' === $slug_arr[0] && !empty( $slug_arr[1] ) ){
          $value = $this->resolveTaxFilterValues( $slug_arr[1], $value );
        }

        /* FOR CHECKBOX */
        if( is_array($value) && !array_filter( $value ) ){ $value = array(); }      // ARRAY IS ACTUALLY EMPTY
        if( is_array( $value ) ){ $value = implode( ',', $value ); }

        if( count( $slug_arr ) > 1 && $value ){

					// LOOK FOR FIELD TYPE
          switch( $slug_arr[0] ){
            case 'tax':
              array_push( $data['tax'], $slug_arr[1].":".$value );
              break;

            case 'postdate':
              array_push( $data['date'], $slug_arr[1].":".$value );
							break;
          }
        }
      }
    }

		//ORBIT_UTIL::getInstance()->test( $data );

    // ITERATE THROUGH THE DATA ARRAY AND CONVERT THEM INTO STRING EQUIVALENT
    foreach( $data as $slug => $value_arr ){
      if( is_array( $value_arr ) ){
				$operator = 'AND';
				//if( $slug == 'date' ){ $operator = 'OR'; }
        $data[ $slug ] = implode( $operator, $value_arr );
      }
    }

    return $data;
  }

  private function resolveTaxFilterValues( $taxonomy, $value ){
    // Resolve the whole selection before commas become list separators.
    // A tax query uses the same field for every item in a checkbox group.
    $names = array_filter( (array) $value, 'is_string' );
    if( !preg_grep( '/,/', $names ) ){ return $value; }

    $names = wp_unslash( array_diff( $names, array( '' ) ) );
    $terms = get_terms( array(
      'taxonomy'   => $taxonomy,
      'name'       => $names,
      'hide_empty' => false,
      'fields'     => 'id=>name'
    ) );

    // Keep existing comma-separated slug or ID lists if these are not term names.
    if( is_wp_error( $terms ) || array_diff( $names, $terms ) ){ return $value; }
    return array_keys( $terms );
  }

  /*
  * CONVERT STRING INTO AN ARRAY USING A SEPERATOR
  * WRAPPER FOR EXPLODE FUNCTION IN PHP
  */
  function explode_to_arr( $str, $seperator = ',' ){
		return ! empty( $str ) ? explode( $seperator, $str ) : '';
	}


  function _eachTaxItem( $tax ){
    // CHECK FOR INLINE PARAMETERS
    if( strpos( $tax, '(' ) !== false && strpos( $tax, ')' ) !== false ){
      // REMOVE THE BRACKETS
      // THIS FUNCTION WON'T WORK FOR NESTED QUERIES
      $tax = str_replace( "(", "", $tax );
      $tax = str_replace( ")", "", $tax );
      return $this->getTaxQueryParams( $tax );
    }

    $temp = $this->explode_to_arr( $tax, ':' );
    if( count( $temp ) > 1 ){
      $terms = $this->explode_to_arr( $temp[1] );
      if( count( $terms ) ){
        return array(
          'taxonomy'	=> $temp[0],
          'field'		  => apply_filters( 'orbit_tax_query_params_'.$temp[0], $this->getVariableType( $terms[0] ) ),
          'terms'		  => $terms
        );
      }
    }
    return array();
  }

  /*
  * SHOULD RETURN # OR &
  * # - OR OPERATOR
  * & - AND OPERATOR
  * LOGIC IS TO FIND THE OPERATOR THAT COMES FIRST AND ASSUME THAT IT FOLLOWS THE SAME PATTERN
  */
  function _getInlineRelationalOperator( $tax_query_str ){
    $or_index = strpos( $tax_query_str, 'OR' );
    $and_index = strpos( $tax_query_str, 'AND' );

		//echo $or_index." ". $and_index;

		if( $or_index && $or_index < $and_index ) return 'OR';
		elseif ( $and_index ) {
			return 'AND';
		}
    return 'AND';
  }

  /*
  * ORBIT QUERY
  * TAXONOMY QUERY PARAMS FROM STRING
  */
  function getTaxQueryParams( $tax_query_str ){
    $tax_query_str = str_replace( "amp;", "", $tax_query_str );

    $operator = $this->_getInlineRelationalOperator( $tax_query_str );

		//echo $operator;

		$tax_arr = $this->explode_to_arr( $tax_query_str, $operator );

    $tax_query = array(
      'relation' => $operator // == '#' ? "OR" : "AND"
    );

    foreach( $tax_arr as $tax ){
      $temp_tax_query = $this->_eachTaxItem( $tax );
      if( count( $temp_tax_query ) ){
        array_push( $tax_query, $temp_tax_query );
      }
    }

    //ORBIT_UTIL::getInstance()->test( $tax_query );

    return $tax_query;
  }

  /*
  * ORBIT QUERY
  * DATE QUERY PARAMS FROM STRING
  */
  function getDateQueryParams( $date_query_str ){
    $date_query = array();
    $date_arr = $this->explode_to_arr( $date_query_str, "AND" );
    foreach( $date_arr as $value_str ){
      $temp = $this->explode_to_arr( $value_str, ':' );
      if( count( $temp ) > 1 ){ $date_query[ $temp[0] ] = $temp[1]; }
    }
		if( is_array( $date_query ) && count( $date_query ) ){
			$date_query['inclusive'] = true;
		}
    return $date_query;
  }

  /*
  * CREATE SHORTCODE FROM AN ARRAY OF ATTRIBUTES
  * CAN BE USED IN THE FUTURE FOR SITEORIGIN WIDGETS
  * CURRENTLY USED WITHIN: ORBIT QUERY
  * ACCEPTS THE FOLLOWING PARAMETERS: SHORTCODE STRING, OBJECT OF ARRAY, ATTRIBUTES OF THE SHORTCODE THAT NEEDS TO BE ACCEPTED
  */
  function createShortcode( $shortcode, $params, $atts ){
    $shortcode_str = "[".$shortcode;

    // ITERATE THROUGH EACH PARAMS AND ONLY ASSIGN THOSE THAT ARE PART OF TEH SHORTCODE ATTRIBUTES
    foreach( $params as $slug => $value ){
      if( in_array( $slug, $atts ) ){ $shortcode_str .= " ".$slug."='".$value."'"; }
    }
    $shortcode_str .= "]";
    return $shortcode_str;
  }

  // CHECKS THE TYPE OF A VARIABLE
  function getVariableType( $input ){
    $type = "undefined";
    if( !empty( $input ) ){

      if( is_string( $input ) ){
        // ctype_digit checks whether the string is a number or not
        if( ctype_digit( $input ) ){
          $type = "id";
        }
        else if( !( preg_match( '/\s/', $input ) ) ){
          $type = "slug";
        }
        else{
          $type = "name";
        }
      }
      else if( is_int( $input ) ) {
        $type = "id";
      }
    }
    return $type;
  }

  function test( $data ){
    echo "<pre>";
    print_r( $data );
    echo "</pre>";
  }

}

ORBIT_UTIL::getInstance();

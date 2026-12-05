/* eslint-disable react-refresh/only-export-components */
// Ikon react-feather + kelas "feather", karena CSS template Fastkart menata ikon lewat .feather
import * as F from 'react-feather'

const wrap = (Icon) => {
  const Wrapped = ({ className = '', ...props }) => <Icon className={`feather ${className}`.trim()} {...props} />
  return Wrapped
}

export const AlignLeft = wrap(F.AlignLeft)
export const Box = wrap(F.Box)
export const ChevronLeft = wrap(F.ChevronLeft)
export const ChevronRight = wrap(F.ChevronRight)
export const Clock = wrap(F.Clock)
export const CreditCard = wrap(F.CreditCard)
export const Eye = wrap(F.Eye)
export const Heart = wrap(F.Heart)
export const Home = wrap(F.Home)
export const LogOut = wrap(F.LogOut)
export const Mail = wrap(F.Mail)
export const MapPin = wrap(F.MapPin)
export const Phone = wrap(F.Phone)
export const PhoneCall = wrap(F.PhoneCall)
export const Play = wrap(F.Play)
export const Search = wrap(F.Search)
export const ShoppingBag = wrap(F.ShoppingBag)
export const ShoppingCart = wrap(F.ShoppingCart)
export const Star = wrap(F.Star)
export const User = wrap(F.User)
export const X = wrap(F.X)
export const Zap = wrap(F.Zap)
